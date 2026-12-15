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
     * @param Closure(): DistrictCatalogue $catalogue
     * @param Closure(): RuianImporter $importer
     * @param Closure(): Datasets $datasets
     * @param Closure(): TileStore $tiles
     * @param Closure(): AfterImport $afterImport
     */
    public function __construct(
        private readonly Closure $catalogue,
        private readonly Closure $importer,
        private readonly Closure $datasets,
        private readonly Closure $tiles,
        private readonly Closure $afterImport,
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
                default: (string) DistrictCatalogue::DEFAULT_DISTRICT,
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
        if ($municipalities === []) {
            /** @var string $district */
            $district = $input->getOption('district');
            $municipalities = ($this->catalogue)()->municipalities((int) $district);
            $output->writeln(sprintf('Okres %d: %d obce', (int) $district, count($municipalities)));
        }

        $importer = ($this->importer)();
        foreach ($municipalities as $code) {
            $report = $importer->importMunicipality((int) $code, new DateTimeImmutable($date));
            $output->writeln(sprintf(
                '%s: %d parcels, %d addresses, %d cadastral areas, data as of %s, rounding gap closed on %d parcels',
                $report->municipality,
                $report->count(RuianTable::Parcel),
                $report->count(RuianTable::AddressPoint),
                $report->count(RuianTable::CadastralArea),
                $report->datasetDate->format('Y-m-d'),
                $report->roundedParcels,
            ));
            ($this->datasets)()->record('ruian', $report->datasetDate);
        }
        $output->writeln(sprintf('%d tiles are live.', ($this->tiles)()->rebuild()));
        ($this->afterImport)()->run($output);

        return Command::SUCCESS;
    }
}
