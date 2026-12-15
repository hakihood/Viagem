<?php

declare(strict_types=1);

namespace Viagem\Parcels;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * GET /api/admin/blocks?minArea=: blocks of contiguous farmland of at least minArea m².
 */
final readonly class BlocksHandler implements RequestHandlerInterface
{
    public function __construct(
        private FarmlandBlocks $blocks,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $minArea = $request->getQueryParams()['minArea'] ?? '';
        if (!is_string($minArea) || !ctype_digit($minArea) || (int) $minArea < 1) {
            return Json::response(['error' => 'min_area'], 400);
        }

        return Json::response(['blocks' => $this->blocks->above((int) $minArea)]);
    }
}
