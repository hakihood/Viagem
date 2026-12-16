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
    name: 'ruian:sync',
    description: 'Applies the daily RÚIAN change files since the last import or sync, with a full import when needed',
)]
final class SyncCommand extends Command
{
    /**
     * @param Closure(): ChangeSync $sync
     * @param Closure(): RuianStore $store
     * @param Closure(): ParcelListeners $listeners
     * @param Closure(): TileStore $tiles
     * @param Closure(): Datasets $datasets
     * @param string $defaultDistrict the okres to import in full when --district is not given
     *
     * @mago-expect lint:excessive-parameter-list the dependencies of a command, each one a closure that builds it late
     */
    public function __construct(
        private readonly Closure $sync,
        private readonly Closure $store,
        private readonly Closure $listeners,
        private readonly Closure $tiles,
        private readonly Closure $datasets,
        private readonly string $defaultDistrict,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addOption(
            'district',
            mode: InputOption::VALUE_REQUIRED,
            description: 'RÚIAN code of the okres to import in full when the change files do not chain on',
            default: $this->defaultDistrict,
        )->addOption(
            'full-import',
            mode: InputOption::VALUE_NONE,
            description: 'Import the okres from the files of the last month first, then apply the change files since',
        );
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $district */
        $district = $input->getOption('district');
        $mode = $input->getOption('full-import') === true ? SyncMode::AfterFullImport : SyncMode::Changes;
        $log = static function (string $line) use ($output): void {
            $output->writeln($line);
        };

        ($this->store)()->exclusively(function () use ($district, $mode, $log, $output): void {
            $datasets = ($this->datasets)();
            $changed = ($this->sync)()->run((int) $district, $mode, $log);
            // Also when an earlier run recorded the new date, then failed before the tiles were live.
            if (
                !$changed
                && $datasets->date('ruian')?->getTimestamp() === $datasets->date(
                    RuianModule::TILES_DATASET,
                )?->getTimestamp()
            ) {
                $output->writeln('No parcel changed, the tiles stay as they are.');

                return;
            }
            $datasets->forget(RuianModule::TILES_DATASET);
            ($this->listeners)()->parcelsChanged();
            $output->writeln(sprintf('%d tiles are live.', ($this->tiles)()->rebuild()));
            $dataDay = $datasets->date('ruian');
            if ($dataDay instanceof DateTimeImmutable) {
                $datasets->record(RuianModule::TILES_DATASET, $dataDay);
            }
        });

        return Command::SUCCESS;
    }
}
