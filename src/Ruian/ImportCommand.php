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

#[AsCommand(
    name: 'ruian:import',
    description: 'Imports parcels, addresses and boundaries of every obec in an okres, or of single obce, from RÚIAN',
)]
final class ImportCommand extends Command
{
    /**
     * @param Closure(): DistrictImport $import
     * @param Closure(): ParcelPublishing $publishing
     * @param string $defaultDistrict the okres to import when --district is not given
     */
    public function __construct(
        private readonly Closure $import,
        private readonly Closure $publishing,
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

        $log = static function (string $line) use ($output): void {
            $output->writeln($line);
        };

        ($this->publishing)()->publish(
            function () use ($district, $municipalities, $date, $log): bool {
                ($this->import)()->run(
                    (int) $district,
                    array_map(intval(...), $municipalities),
                    new DateTimeImmutable($date),
                    $log,
                );

                // An import replaces whole obce, so it always counts as a change, also with --municipality.
                return true;
            },
            $log,
        );

        return Command::SUCCESS;
    }
}
