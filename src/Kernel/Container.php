<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use Closure;
use LogicException;

/**
 * The composition root's service registry: every object is wired by hand in a
 * module's wire() method and created lazily once, on first use.
 */
final class Container
{
    /** @var array<class-string, Closure(self): object> */
    private array $factories = [];

    /** @var array<class-string, object> */
    private array $instances = [];

    /**
     * @template T of object
     * @param class-string<T> $id
     * @param Closure(self): T $factory
     */
    public function set(string $id, Closure $factory): void
    {
        if (array_key_exists($id, $this->factories)) {
            throw new LogicException(sprintf('Service %s is already wired.', $id));
        }

        $this->factories[$id] = $factory;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (!array_key_exists($id, $this->instances)) {
            $factory = $this->factories[$id] ?? throw new LogicException(sprintf('Service %s is not wired.', $id));
            $this->instances[$id] = $factory($this);
        }

        $instance = $this->instances[$id];

        if (!$instance instanceof $id) {
            throw new LogicException(sprintf('Service %s was wired to a %s.', $id, $instance::class));
        }

        return $instance;
    }
}
