<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use Closure;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * What other modules do after every import from RÚIAN, once the new territory is in the
 * database and its tiles are live. A module adds a step in its wire().
 */
final class AfterImport
{
    /** @var list<Closure(OutputInterface): void> */
    private array $steps = [];

    /**
     * @param Closure(OutputInterface): void $step
     */
    public function add(Closure $step): void
    {
        $this->steps[] = $step;
    }

    public function run(OutputInterface $output): void
    {
        foreach ($this->steps as $step) {
            $step($output);
        }
    }
}
