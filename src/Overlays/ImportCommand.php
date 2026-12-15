<?php

declare(strict_types=1);

namespace Viagem\Overlays;

use Closure;
use DateTimeImmutable;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Viagem\Platform\Datasets;
use Viagem\Tiles\TileStore;

#[AsCommand(
    name: 'overlays:import',
    description: 'Imports LPIS, flood zones Q100 and protected areas for the imported obce',
)]
final class ImportCommand extends Command
{
    /**
     * @param Closure(): LpisImporter $lpis
     * @param Closure(): FloodZoneImporter $floodZones
     * @param Closure(): ProtectedAreaImporter $protectedAreas
     * @param Closure(): Datasets $datasets
     * @param Closure(): TileStore $tiles
     */
    public function __construct(
        private readonly Closure $lpis,
        private readonly Closure $floodZones,
        private readonly Closure $protectedAreas,
        private readonly Closure $datasets,
        private readonly Closure $tiles,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addOption(
            'lpis-date',
            mode: InputOption::VALUE_REQUIRED,
            description: 'Day of the LPIS export, as in its file name',
        );
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $lpisDate = $input->getOption('lpis-date');
        if (!is_string($lpisDate) || $lpisDate === '') {
            $output->writeln('<error>Name the day of the LPIS export with --lpis-date=<YYYY-MM-DD>.</error>');

            return Command::INVALID;
        }
        $datasets = ($this->datasets)();

        $date = new DateTimeImmutable($lpisDate)->setTime(hour: 0, minute: 0);
        $blocks = ($this->lpis)()->import($date);
        $datasets->record('lpis', $date);
        $output->writeln(sprintf('LPIS: %d díly půdních bloků, data as of %s', $blocks, $date->format('Y-m-d')));

        $floodZonesDate = ($this->floodZones)()->import();
        $datasets->record('q100', $floodZonesDate);
        $output->writeln(sprintf('Q100: data as of %s', $floodZonesDate->format('Y-m-d')));

        // The WFS serves the current data and states no date, so the day of the import stands in.
        $areas = ($this->protectedAreas)()->import();
        $today = new DateTimeImmutable('today');
        $datasets->record('protected_areas', $today);
        $output->writeln(sprintf('Protected areas: %d, data as of %s', $areas, $today->format('Y-m-d')));

        $output->writeln(sprintf('%d tiles are live.', ($this->tiles)()->rebuild()));

        return Command::SUCCESS;
    }
}
