<?php

declare(strict_types=1);

namespace Viagem\Acquisition;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * GET /api/admin/acquisition: every parcel that has a stav výkupu, for colouring the map.
 */
final readonly class AcquisitionMapHandler implements RequestHandlerInterface
{
    public function __construct(
        private AcquisitionStatuses $statuses,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return Json::response($this->statuses->map());
    }
}
