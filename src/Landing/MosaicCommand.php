<?php

declare(strict_types=1);

namespace Viagem\Landing;

use Closure;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Draws the mosaic of the landing page again. Every import and sync does it on its own, this
 * command is for data imported before.
 */
#[AsCommand(name: 'landing:mosaic', description: 'Draws the mosaic of parcels for the landing page')]
final class MosaicCommand extends Command
{
    /**
     * @param Closure(): ParcelMosaic $mosaic
     */
    public function __construct(
        private readonly Closure $mosaic,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $done = ($this->mosaic)()->draw();
        if ($done === null) {
            $output->writeln('<error>Nothing is imported yet. Run ruian:import first.</error>');

            return Command::FAILURE;
        }
        $output->writeln($done);

        return Command::SUCCESS;
    }
}
