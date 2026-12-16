<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use Override;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;
use Viagem\Kernel\SharedCache;

/**
 * GET /api/parcels/{id}/shape: the boundary of one parcel as a GeoJSON polygon in degrees,
 * for its 3D preview. The tiles hold it only cut at their edges and rounded to their grid.
 */
final readonly class ParcelShapeHandler implements RequestHandlerInterface
{
    public function __construct(
        private PDO $pdo,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        // Seven decimals of a degree are about a centimetre, the precision of RÚIAN.
        $statement = $this->pdo->prepare('
            SELECT ST_AsGeoJSON(ST_Transform(geom, 4326), maxdecimaldigits => 7, options => 0)
            FROM parcel WHERE id = :id
        ');
        $statement->execute(['id' => RouteAttribute::integer($request, 'id')]);
        $shape = $statement->fetchColumn();
        if (!is_string($shape)) {
            return Json::response(['error' => 'not_found'], 404);
        }

        return SharedCache::allow(Json::response(json_decode($shape, associative: true, flags: JSON_THROW_ON_ERROR)));
    }
}
