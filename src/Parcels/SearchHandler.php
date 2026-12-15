<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * GET /api/search?q=: suggestions for what has been typed so far.
 */
final readonly class SearchHandler implements RequestHandlerInterface
{
    public function __construct(
        private Search $search,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $query = $request->getQueryParams()['q'] ?? '';

        return Json::response(['results' => is_string($query) ? $this->search->suggest($query) : []]);
    }
}
