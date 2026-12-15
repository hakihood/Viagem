<?php

declare(strict_types=1);

namespace Viagem\Campaigns;

use Nyholm\Psr7\Response;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;

/**
 * POST /api/admin/export/csv and /api/admin/export/geojson: the selected parcels as a file.
 */
final readonly class ExportHandler implements RequestHandlerInterface
{
    public function __construct(
        private ParcelExport $export,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $ids = ParcelIds::read(Json::body($request) ?? []);
        if ($ids === null) {
            return Json::response(['error' => 'parcels'], 422);
        }

        return match (RouteAttribute::text($request, 'format')) {
            'csv' => self::file('parcely.csv', 'text/csv; charset=utf-8', $this->export->csv($ids)),
            'geojson' => self::file('parcely.geojson', 'application/geo+json', $this->export->geoJson($ids)),
            default => Json::response(['error' => 'not_found'], 404),
        };
    }

    private static function file(string $name, string $type, string $content): ResponseInterface
    {
        return new Response(
            200,
            ['Content-Type' => $type, 'Content-Disposition' => sprintf('attachment; filename="%s"', $name)],
            $content,
        );
    }
}
