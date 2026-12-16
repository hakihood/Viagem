<?php

declare(strict_types=1);

namespace Viagem\Ruian;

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
    name: 'ruian:import',
    description: 'Imports parcels, addresses and boundaries of every obec in an okres, or of single obce, from RÚIAN',
)]
final class ImportCommand extends Command
{
    /**
     * @param Closure(): DistrictImport $import
     * @param Closure(): RuianStore $store
     * @param Closure(): ParcelListeners $listeners
     * @param Closure(): TileStore $tiles
     * @param Closure(): AfterImport $afterImport
     * @param Closure(): Datasets $datasets
     * @param string $defaultDistrict the okres to import when --district is not given
     *
     * @mago-expect lint:excessive-parameter-list the dependencies of a command, each one a closure that builds it late
     */
    public function __construct(
        private readonly Closure $import,
        private readonly Closure $store,
        private readonly Closure $listeners,
        private readonly Closure $tiles,
        private readonly Closure $afterImport,
        private readonly Closure $datasets,
        private readonly string $defaultDistrict,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption(
                'district',
                mode: InputOption::VALUE_REQUIRED,
                description: 'RÚIAN code of the okres whose obce to import',
                default: $this->defaultDistrict,
            )
            ->addOption(
                'municipality',
                mode: InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                description: 'RÚIAN code of a single obec instead of the okres, repeat for more of them',
            )
            ->addOption(
                'date',
                mode: InputOption::VALUE_REQUIRED,
                description: 'Last day of the month to import',
                default: 'last day of previous month',
            );
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var list<string> $municipalities */
        $municipalities = $input->getOption('municipality');
        /** @var string $date */
        $date = $input->getOption('date');
        /** @var string $district */
        $district = $input->getOption('district');

        ($this->store)()->exclusively(function () use ($district, $municipalities, $date, $output): void {
            $datasets = ($this->datasets)();
            // Until the tiles are built, the next sync must not take them for current.
            $datasets->forget(RuianModule::TILES_DATASET);
            ($this->import)()->run(
                (int) $district,
                array_map(intval(...), $municipalities),
                new DateTimeImmutable($date),
                static function (string $line) use ($output): void {
                    $output->writeln($line);
                },
            );
            ($this->listeners)()->parcelsChanged();
            $output->writeln(sprintf('%d tiles are live.', ($this->tiles)()->rebuild()));
            $dataDay = $datasets->date('ruian');
            if ($dataDay instanceof DateTimeImmutable) {
                $datasets->record(RuianModule::TILES_DATASET, $dataDay);
            }
        });
        // Outside the lock: the basemap comes from the network and touches no parcels.
        ($this->afterImport)()->run($output);

        return Command::SUCCESS;
    }
}
