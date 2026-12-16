<?php

declare(strict_types=1);

namespace Viagem\Basemap;

use Closure;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Cuts the basemap of the imported territory again. Every ruian:import and every ruian:sync
 * that rebuilds the tiles does it on its own when the territory changed, this command is for a
 * newer Protomaps build or after a failed try.
 */
#[AsCommand(name: 'basemap:extract', description: 'Cuts the basemap of the imported okres out of a Protomaps build')]
final class ExtractCommand extends Command
{
    /**
     * @param Closure(): BasemapExtract $basemap
     */
    public function __construct(
        private readonly Closure $basemap,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addOption(
            'source',
            mode: InputOption::VALUE_REQUIRED,
            description: 'URL or path of a Protomaps build, BASEMAP_SOURCE or the newest daily build by default',
        );
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string|null $source */
        $source = $input->getOption('source');
        $done = ($this->basemap)()->extract($source);
        if ($done === null) {
            $output->writeln('<error>Nothing is imported yet. Run ruian:import first.</error>');

            return Command::FAILURE;
        }
        $output->writeln($done);

        return Command::SUCCESS;
    }
}
