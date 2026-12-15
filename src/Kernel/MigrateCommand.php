<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'migrate', description: 'Applies pending database migrations of all modules')]
final class MigrateCommand extends Command
{
    public function __construct(
        private readonly Migrator $migrator,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        $this->migrator->migrate(static function (string $version) use ($output, &$count): void {
            $output->writeln(sprintf('Applied %s', $version));
            $count++;
        });

        if ($count === 0) {
            $output->writeln('Database is up to date.');
        }

        return Command::SUCCESS;
    }
}
