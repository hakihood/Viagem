<?php

declare(strict_types=1);

namespace Viagem\Admin;

use Closure;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Creates an admin account. The password is asked for twice and never echoed.
 */
#[AsCommand(name: 'admin:create-user', description: 'Create an admin account')]
final class CreateUserCommand extends Command
{
    /**
     * @param Closure(): AdminAccounts $accounts
     */
    public function __construct(
        private readonly Closure $accounts,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addArgument('username', InputArgument::REQUIRED, 'The login name');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $username = $input->getArgument('username');
        $username = is_string($username) ? trim($username) : '';
        $password = self::text($io->askHidden('Password'));
        if ($username === '' || $password === '') {
            $io->error('The username and the password must not be empty.');

            return self::FAILURE;
        }
        if (!hash_equals($password, self::text($io->askHidden('Password again')))) {
            $io->error('The passwords differ.');

            return self::FAILURE;
        }

        if (!($this->accounts)()->create($username, $password)) {
            $io->error(sprintf('The account %s already exists.', $username));

            return self::FAILURE;
        }

        $io->success(sprintf('Created the admin account %s.', $username));

        return self::SUCCESS;
    }

    private static function text(mixed $answer): string
    {
        return is_string($answer) ? $answer : '';
    }
}
