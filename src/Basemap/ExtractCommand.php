<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use Closure;
use DateTimeImmutable;
use Override;
use PDO;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Viagem\Platform\Datasets;

/**
 * Cuts the imported okres out of a Protomaps basemap build with `pmtiles extract`. The web
 * server hands the file out as it is, the browser reads it with range requests.
 */
#[AsCommand(name: 'basemap:extract', description: 'Cuts the basemap of the imported okres out of a Protomaps build')]
final class ExtractCommand extends Command
{
    /** The list of daily Protomaps builds, the newest last. */
    private const string BUILDS = 'https://build-metadata.protomaps.dev/builds.json';

    private const string BUILD = 'https://build.protomaps.com/%s';

    /** About a kilometre around the okres, so its edge never meets the end of the map. */
    private const float MARGIN_DEGREES = 0.01;

    /**
     * @param Closure(): PDO $pdo
     * @param Closure(): Datasets $datasets
     * @param string $directory where the web server finds basemap.pmtiles
     */
    public function __construct(
        private readonly Closure $pdo,
        private readonly Closure $datasets,
        private readonly string $directory,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addOption(
            'source',
            mode: InputOption::VALUE_REQUIRED,
            description: 'URL or path of a Protomaps build, the newest daily build by default',
        );
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $bounds = $this->bounds();
        if ($bounds === null) {
            $output->writeln('<error>Nothing is imported yet. Run ruian:import first.</error>');

            return Command::FAILURE;
        }
        /** @var string|null $source */
        $source = $input->getOption('source');
        $source ??= self::newestBuild();

        if (!is_dir($this->directory)) {
            mkdir($this->directory, recursive: true);
        }
        $target = $this->directory . '/basemap.pmtiles';
        $partial = $target . '.partial';
        self::extract($source, $partial, $bounds);
        $metadata = new PmtilesArchive($partial)->metadata();
        rename($partial, $target);

        $osm = $metadata['planetiler:osm:osmosisreplicationtime'] ?? null;
        if (is_string($osm)) {
            ($this->datasets)()->record('basemap', new DateTimeImmutable($osm)->setTime(hour: 0, minute: 0));
        }
        $output->writeln(sprintf(
            'The basemap of %s with OpenStreetMap data of %s is in %s.',
            implode(', ', array_map(static fn(float $value): string => sprintf('%.4F', $value), $bounds)),
            is_string($osm) ? $osm : 'an unknown date',
            $target,
        ));

        return Command::SUCCESS;
    }

    /**
     * @return list<float>|null west, south, east and north of the imported obce in degrees
     */
    private function bounds(): ?array
    {
        $statement = ($this->pdo)()->prepare('
            SELECT
                ST_XMin(box) - :margin,
                ST_YMin(box) - :margin,
                ST_XMax(box) + :margin,
                ST_YMax(box) + :margin
            FROM (
                SELECT ST_Transform(ST_SetSRID(ST_Extent(geom_3857)::geometry, 3857), 4326) AS box
                FROM municipality
            ) AS extent
            WHERE box IS NOT NULL
        ');
        $statement->execute(['margin' => self::MARGIN_DEGREES]);
        /** @var list<float|string>|false $row */
        $row = $statement->fetch(PDO::FETCH_NUM);

        return $row === false ? null : array_map(floatval(...), $row);
    }

    private static function newestBuild(): string
    {
        $json = file_get_contents(self::BUILDS);
        if ($json === false) {
            throw new RuntimeException(sprintf('Cannot read the list of Protomaps builds from %s.', self::BUILDS));
        }
        /** @var list<array{key: string}> $builds */
        $builds = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        $newest = end($builds);
        if ($newest === false) {
            throw new RuntimeException('Protomaps lists no builds.');
        }

        return sprintf(self::BUILD, $newest['key']);
    }

    /**
     * @param list<float> $bounds
     */
    private static function extract(string $source, string $target, array $bounds): void
    {
        $command = [
            'pmtiles',
            'extract',
            $source,
            $target,
            '--bbox=' . implode(',', array_map(static fn(float $value): string => sprintf('%.6F', $value), $bounds)),
        ];
        // pmtiles reports its progress at length, so the report goes to a file and not a pipe that could fill up.
        $log = tmpfile();
        $process = $log === false ? false : proc_open($command, [1 => $log, 2 => $log], $pipes);
        if ($log === false || $process === false) {
            throw new RuntimeException('Cannot start pmtiles.');
        }
        if (proc_close($process) !== 0) {
            rewind($log);
            if (is_file($target)) {
                unlink($target);
            }

            throw new RuntimeException(sprintf('pmtiles extract failed: %s', trim((string) stream_get_contents($log))));
        }
    }
}
