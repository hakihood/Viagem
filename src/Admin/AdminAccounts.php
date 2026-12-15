<?php

declare(strict_types=1);

namespace Viagem\Admin;

use PDO;
use SensitiveParameter;

/**
 * Admin accounts with Argon2id password hashes. In demo mode there is also the
 * demo account admin/admin, outside demo mode it is removed with its sessions.
 */
final readonly class AdminAccounts
{
    public const string DEMO_USERNAME = 'admin';

    // The demo password is public by design, it is shown on the login form in demo mode.
    // @mago-expect lint:no-literal-password
    public const string DEMO_PASSWORD = 'admin';

    /** Verified when the username is unknown, so the answer takes as long as for a known one. */
    private const string UNKNOWN_USER_HASH = '$argon2id$v=19$m=65536,t=4,p=1$SGI3eDhVdVhVN0UzdVB3Tg$ZY4WUcSJd5JeeWPs8pCdlBjg1gusES7WhHD36OVhW3M';

    public function __construct(
        private PDO $pdo,
    ) {}

    public function syncDemoAccount(bool $demo): void
    {
        if (!$demo) {
            $this->pdo->exec('DELETE FROM admin_user WHERE demo');

            return;
        }

        $exists = $this->pdo->prepare('SELECT 1 FROM admin_user WHERE username = :username');
        $exists->execute(['username' => self::DEMO_USERNAME]);
        if ($exists->fetchColumn() === false) {
            $this->insert(self::DEMO_USERNAME, self::DEMO_PASSWORD, demo: true);
        }
    }

    /**
     * @return bool false when the username is taken
     */
    public function create(string $username, #[SensitiveParameter] string $password): bool
    {
        return $this->insert($username, $password, demo: false);
    }

    /**
     * @return int|null the id of the account, or null when the credentials are wrong
     */
    public function authenticate(string $username, #[SensitiveParameter] string $password): ?int
    {
        $statement = $this->pdo->prepare('SELECT id, password_hash FROM admin_user WHERE username = :username');
        $statement->execute(['username' => $username]);
        /** @var array{id: int, password_hash: string}|false $account */
        $account = $statement->fetch(PDO::FETCH_ASSOC);

        $verified = password_verify(
            $password,
            $account === false ? self::UNKNOWN_USER_HASH : $account['password_hash'],
        );

        return $account !== false && $verified ? $account['id'] : null;
    }

    private function insert(string $username, #[SensitiveParameter] string $password, bool $demo): bool
    {
        $statement = $this->pdo->prepare('
            INSERT INTO admin_user (username, password_hash, demo) VALUES (:username, :hash, :demo)
            ON CONFLICT (username) DO NOTHING
        ');
        $statement->execute([
            'username' => $username,
            'hash' => password_hash($password, PASSWORD_ARGON2ID),
            'demo' => $demo ? 'true' : 'false',
        ]);

        return $statement->rowCount() === 1;
    }
}
