<?php

declare(strict_types=1);

namespace Viagem\Acquisition;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Admin\AdminSession;
use Viagem\Kernel\Json;
use Viagem\Kernel\RouteAttribute;

/**
 * GET and PUT /api/admin/parcels/{id}/acquisition: the stav výkupu of a parcel with its
 * history. PUT takes {"status": ...}, null removes the stav.
 */
final readonly class ParcelAcquisitionHandler implements RequestHandlerInterface
{
    public function __construct(
        private AcquisitionStatuses $statuses,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $id = RouteAttribute::integer($request, 'id');

        if ($request->getMethod() === 'PUT') {
            $body = Json::body($request) ?? [];
            $value = $body['status'] ?? null;
            $status = is_string($value) ? AcquisitionStatus::tryFrom($value) : null;
            if (!array_key_exists('status', $body) || $value !== null && !$status instanceof AcquisitionStatus) {
                return Json::response(['error' => 'status'], 422);
            }

            if (!$this->statuses->set($id, $status, AdminSession::of($request)->username)) {
                return Json::response(['error' => 'not_found'], 404);
            }
        }

        return Json::response($this->statuses->of($id));
    }
}
