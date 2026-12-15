<?php

declare(strict_types=1);

namespace Viagem\Tiles;

use Closure;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Imports rebuild the tiles by themselves. This is for a changed tile layer.
 */
#[AsCommand(name: 'tiles:rebuild', description: 'Builds all vector tiles again from the imported data')]
final class RebuildCommand extends Command
{
    /**
     * @param Closure(): TileStore $store
     */
    public function __construct(
        private readonly Closure $store,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(sprintf('%d tiles are live.', ($this->store)()->rebuild()));

        return Command::SUCCESS;
    }
}
