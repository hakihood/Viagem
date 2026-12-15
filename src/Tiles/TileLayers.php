<?php

declare(strict_types=1);

namespace Viagem\Tiles;

use LogicException;

/**
 * The registry of tile layers. A module adds its layers in wire().
 */
final class TileLayers
{
    /** @var array<string, TileLayer> */
    private array $layers = [];

    public function add(TileLayer $layer): void
    {
        if (array_key_exists($layer->name, $this->layers)) {
            throw new LogicException(sprintf('Tile layer %s is already registered.', $layer->name));
        }

        $this->layers[$layer->name] = $layer;
    }

    public function get(string $name): ?TileLayer
    {
        return $this->layers[$name] ?? null;
    }

    /**
     * @return list<TileLayer>
     */
    public function all(): array
    {
        return array_values($this->layers);
    }
}
