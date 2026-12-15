<?php

declare(strict_types=1);

namespace Viagem\Platform;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * GET /api/datasets: the date of every imported dataset.
 */
final readonly class DatasetsHandler implements RequestHandlerInterface
{
    public function __construct(
        private Datasets $datasets,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return Json::response((object) $this->datasets->all());
    }
}
