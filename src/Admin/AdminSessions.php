<?php

declare(strict_types=1);

namespace Viagem\Admin;

use DateInterval;
use PDO;
use SensitiveParameter;
use Viagem\Kernel\Clock;

/**
 * Server side admin sessions. A session ends at logout or 12 hours after the login.
 */
final readonly class AdminSessions
{
    public const string LIFETIME = 'PT12H';

    public function __construct(
        private PDO $pdo,
        private Clock $clock,
    ) {}

    public function start(int $userId): string
    {
        $now = $this->clock->now();
        $forget = $this->pdo->prepare('DELETE FROM admin_session WHERE expires_at <= :now');
        $forget->execute(['now' => $now->format(DATE_ATOM)]);

        $token = bin2hex(random_bytes(32));
        $statement = $this->pdo->prepare('
            INSERT INTO admin_session (token_hash, user_id, csrf_token, expires_at)
            VALUES (:token_hash, :user_id, :csrf_token, :expires_at)
        ');
        $statement->execute([
            'token_hash' => self::hash($token),
            'user_id' => $userId,
            'csrf_token' => bin2hex(random_bytes(32)),
            'expires_at' => $now->add(new DateInterval(self::LIFETIME))->format(DATE_ATOM),
        ]);

        return $token;
    }

    public function find(#[SensitiveParameter] string $token): ?AdminSession
    {
        $statement = $this->pdo->prepare('
            SELECT u.username, s.csrf_token
            FROM admin_session s JOIN admin_user u ON u.id = s.user_id
            WHERE s.token_hash = :token_hash AND s.expires_at > :now
        ');
        $statement->execute(['token_hash' => self::hash($token), 'now' => $this->clock->now()->format(DATE_ATOM)]);
        /** @var array{username: string, csrf_token: string}|false $row */
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : new AdminSession($token, $row['username'], $row['csrf_token']);
    }

    public function end(#[SensitiveParameter] string $token): void
    {
        $statement = $this->pdo->prepare('DELETE FROM admin_session WHERE token_hash = :token_hash');
        $statement->execute(['token_hash' => self::hash($token)]);
    }

    private static function hash(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}
