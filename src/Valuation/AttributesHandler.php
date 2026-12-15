<?php

declare(strict_types=1);

namespace Viagem\Valuation;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * GET /api/admin/parcels/attributes: the admin attributes of parcels, which the map applies
 * as feature state. The public tiles never carry them (ADR 0003 and 0004).
 */
final readonly class AttributesHandler implements RequestHandlerInterface
{
    public function __construct(
        private ParcelAttributes $attributes,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return Json::response($this->attributes->all());
    }
}
