<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;
use Viagem\Kernel\SharedCache;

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

        // The database refuses text that is not valid UTF-8, and nothing is called that anyway.
        $readable = is_string($query) && mb_check_encoding($query, encoding: 'UTF-8');

        return SharedCache::allow(Json::response(['results' => $readable ? $this->search->suggest($query) : []]));
    }
}
