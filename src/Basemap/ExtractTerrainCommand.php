<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use Closure;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Cuts the terrain of the imported territory. Every ruian:import and every ruian:sync that
 * rebuilds the tiles does it on its own when the territory changed, this command is for data
 * imported before, for a newer Mapterhorn release and after a failed try.
 */
#[AsCommand(name: 'terrain:extract', description: 'Cuts the terrain of the imported okres out of Mapterhorn')]
final class ExtractTerrainCommand extends Command
{
    /**
     * @param Closure(): TerrainExtract $terrain
     */
    public function __construct(
        private readonly Closure $terrain,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $done = ($this->terrain)()->extract();
        if ($done === null) {
            $output->writeln('<error>Nothing is imported yet. Run ruian:import first.</error>');

            return Command::FAILURE;
        }
        $output->writeln($done);

        return Command::SUCCESS;
    }
}
