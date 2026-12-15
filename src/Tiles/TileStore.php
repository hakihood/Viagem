<?php

declare(strict_types=1);

namespace Viagem\Tiles;

use Closure;
use PDO;
use PDOStatement;
use Throwable;

/**
 * Every vector tile of the app, generated ahead of time and stored compressed, so that
 * serving one is a single lookup (ADR 0003).
 */
final readonly class TileStore
{
    /**
     * Geometry is kept this share of the extent outside the tile, so outlines do not show
     * the tile edges.
     */
    private const int BUFFER_SHARE = 64;

    /**
     * Features without an id go into a vector layer of their own, named after the tile layer
     * with this suffix. The browser skips a vector layer that no style reads, but would parse
     * every feature of one that a style reads.
     */
    private const string POINTS_SUFFIX = '_points';

    /** Serialises rebuilds, for example of a nightly sync and an import run by hand. */
    private const int LOCK_KEY = 72_616_702;

    /** The web mercator tile pyramid covers this square, [-HALF_WORLD, HALF_WORLD] metres both ways. */
    private const float HALF_WORLD = 20_037_508.342789244;

    public function __construct(
        private PDO $pdo,
        private TileLayers $layers,
        private ForkedWorkers $workers,
    ) {}

    /**
     * Builds all tiles of all layers from the current data. Call it once after every import.
     *
     * The tiles grow under a new data version while the old one stays live. When all of them
     * are in, the new version goes live in one step and the old one is deleted. When anything
     * fails, the old version simply stays.
     *
     * @return int the number of tiles built
     */
    public function rebuild(): int
    {
        $this->pdo->exec(sprintf('SELECT pg_advisory_lock(%d)', self::LOCK_KEY));
        try {
            $version = (string) $this->value('INSERT INTO tile_version DEFAULT VALUES RETURNING id');
            $jobs = [];
            foreach ($this->layers->all() as $layer) {
                foreach ($this->register($layer, $version) as $tile) {
                    $jobs[] = new TileJob($layer, $tile);
                }
            }
            $this->workers->run($jobs, static fn(PDO $pdo): Closure => self::builder($pdo, $version));
            $this->goLive($version);

            return (int) $this->value('SELECT count(*) FROM tile WHERE version_id = :version', ['version' => $version]);
        } finally {
            // The replaced version, or the unfinished one after a failure.
            $this->pdo->exec('DELETE FROM tile_version WHERE NOT live');
            $this->pdo->exec(sprintf('SELECT pg_advisory_unlock(%d)', self::LOCK_KEY));
        }
    }

    /**
     * @return string|null the brotli compressed tile, empty when the tile has no features,
     *     null when the data version does not exist (any more)
     */
    public function tile(string $version, string $layer, TileId $tile): ?string
    {
        $statement = $this->pdo->prepare('
            SELECT tile.data
            FROM tile_version v
            LEFT JOIN tile ON tile.version_id = v.id AND layer = :layer AND z = :z AND x = :x AND y = :y
            WHERE v.id = :version
        ');
        $statement->execute([
            'version' => $version,
            'layer' => $layer,
            'z' => $tile->z,
            'x' => $tile->x,
            'y' => $tile->y,
        ]);
        $row = $statement->fetch(PDO::FETCH_NUM);

        return is_array($row) ? self::bytes($row[0]) : null;
    }

    /**
     * @return LiveLayer|null the layer in the live data version, null before the first build
     */
    public function live(string $layer): ?LiveLayer
    {
        $statement = $this->pdo->prepare('
            SELECT version_id, attribution, bounds
            FROM tile_layer JOIN tile_version ON id = version_id
            WHERE live AND name = :layer
        ');
        $statement->execute(['layer' => $layer]);
        /** @var array{version_id: string, attribution: string, bounds: string}|false $row */
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        /** @var array{float, float, float, float} $bounds */
        $bounds = json_decode($row['bounds'], flags: JSON_THROW_ON_ERROR);

        return new LiveLayer($row['version_id'], $row['attribution'], $bounds);
    }

    /**
     * Records the layer under the new version.
     *
     * @return list<TileId> the tiles that can contain its data, low zooms (the heavy tiles) first
     */
    private function register(TileLayer $layer, string $version): array
    {
        $statement = $this->pdo->prepare(sprintf(
            "WITH extent AS MATERIALIZED (SELECT ST_SetSRID((%s)::geometry, 3857) AS box),
            registered AS (
                INSERT INTO tile_layer (version_id, name, attribution, bounds)
                SELECT :version, :name, (%s), coalesce(
                    jsonb_build_array(ST_XMin(degrees), ST_YMin(degrees), ST_XMax(degrees), ST_YMax(degrees)),
                    '[0, 0, 0, 0]'
                )
                FROM extent, ST_Transform(box, 4326) AS degrees
            )
            SELECT z, x, y
            FROM extent,
                generate_series(CAST(:min_zoom AS integer), CAST(:max_zoom AS integer)) AS z,
                LATERAL (SELECT (2 * %3\$.15F) / 2 ^ z AS size) AS tile,
                generate_series(
                    floor((ST_XMin(box) + %3\$.15F) / size)::integer,
                    floor((ST_XMax(box) + %3\$.15F) / size)::integer
                ) AS x,
                generate_series(
                    floor((%3\$.15F - ST_YMax(box)) / size)::integer,
                    floor((%3\$.15F - ST_YMin(box)) / size)::integer
                ) AS y
            ORDER BY z, x, y",
            $layer->extent,
            $layer->attribution,
            self::HALF_WORLD,
        ));
        $statement->execute([
            'version' => $version,
            'name' => $layer->name,
            'min_zoom' => $layer->minZoom,
            'max_zoom' => $layer->maxZoom,
        ]);
        /** @var list<array{z: int, x: int, y: int}> $rows */
        $rows = $statement->fetchAll();

        return array_map(static fn(array $row): TileId => new TileId($row['z'], $row['x'], $row['y']), $rows);
    }

    /**
     * @return Closure(TileJob): void generates and stores one tile, unless it is empty
     */
    private static function builder(PDO $pdo, string $version): Closure
    {
        // Losing the last tiles in a crash is fine, the version would not have gone live.
        $pdo->exec('SET synchronous_commit = off');
        $insert = $pdo->prepare('INSERT INTO tile (version_id, layer, z, x, y, data) VALUES (?, ?, ?, ?, ?, ?)');
        /** @var array<string, PDOStatement> $generators */
        $generators = [];

        return static function (TileJob $job) use ($pdo, $version, $insert, &$generators): void {
            $layer = $job->layer;
            $tile = $job->tile;
            $generators[$layer->name] ??= $pdo->prepare(self::tileSql($layer));
            $generate = $generators[$layer->name];
            $generate->execute(['z' => $tile->z, 'x' => $tile->x, 'y' => $tile->y]);
            $mvt = self::bytes($generate->fetchColumn());
            if ($mvt === '') {
                return;
            }

            $insert->bindValue(1, $version);
            $insert->bindValue(2, $layer->name);
            $insert->bindValue(3, $tile->z, PDO::PARAM_INT);
            $insert->bindValue(4, $tile->x, PDO::PARAM_INT);
            $insert->bindValue(5, $tile->y, PDO::PARAM_INT);
            $insert->bindValue(6, brotli_compress($mvt, BROTLI_COMPRESS_LEVEL_MAX), PDO::PARAM_LOB);
            $insert->execute();
        };
    }

    private static function tileSql(TileLayer $layer): string
    {
        $extents = $layer->extents;
        krsort($extents);
        $extent = 'CASE';
        foreach ($extents as $zoom => $units) {
            $extent .= sprintf(' WHEN :z >= %d THEN %d', $zoom, $units);
        }

        return sprintf(
            "WITH tile AS MATERIALIZED (
                SELECT
                    CAST(:z AS integer) AS z,
                    extent,
                    extent / %2\$d AS buffer,
                    ST_TileEnvelope(:z, :x, :y) AS envelope,
                    ST_TileEnvelope(:z, :x, :y, margin => %3\$F) AS buffered
                FROM (SELECT %4\$s END AS extent) AS grid
            ),
            features AS (%1\$s)
            SELECT
                ST_AsMVT(features, '%5\$s', (SELECT extent FROM tile), 'geom', 'id') FILTER (WHERE id IS NOT NULL)
                || ST_AsMVT(features, '%5\$s%6\$s', (SELECT extent FROM tile), 'geom', 'id') FILTER (WHERE id IS NULL)
            FROM features WHERE geom IS NOT NULL",
            $layer->features,
            self::BUFFER_SHARE,
            1 / self::BUFFER_SHARE,
            $extent,
            $layer->name,
            self::POINTS_SUFFIX,
        );
    }

    private function goLive(string $version): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec('UPDATE tile_version SET live = false WHERE live');
            $this->pdo->prepare('UPDATE tile_version SET live = true WHERE id = ?')->execute([$version]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }
    }

    /**
     * @param array<string, string> $parameters
     */
    private function value(string $sql, array $parameters = []): string|int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        /** @var string|int */
        return $statement->fetchColumn();
    }

    /**
     * PDO hands bytea over as a stream.
     */
    private static function bytes(mixed $column): string
    {
        return is_resource($column) ? (string) stream_get_contents($column) : '';
    }
}
