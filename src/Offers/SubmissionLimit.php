<?php

declare(strict_types=1);

namespace Viagem\Offers;

use DateInterval;
use PDO;
use Viagem\Kernel\Clock;

/**
 * The rate limit on offers per IP address, without cookies or third parties.
 * Only a hash of the address is stored, and only for the length of the window.
 */
final readonly class SubmissionLimit
{
    /** Offers one address may submit within the window. */
    public const int OFFERS = 5;

    public const string WINDOW = 'PT1H';

    public function __construct(
        private PDO $pdo,
        private Clock $clock,
    ) {}

    public function allows(string $ip): bool
    {
        $now = $this->clock->now();
        $since = $now->sub(new DateInterval(self::WINDOW));

        $forget = $this->pdo->prepare('DELETE FROM sale_offer_attempt WHERE attempted_at <= :since');
        $forget->execute(['since' => $since->format(DATE_ATOM)]);

        $count = $this->pdo->prepare('SELECT count(*) FROM sale_offer_attempt WHERE ip_hash = :ip');
        $count->execute(['ip' => self::hash($ip)]);

        return (int) $count->fetchColumn() < self::OFFERS;
    }

    public function record(string $ip): void
    {
        $statement = $this->pdo->prepare('
            INSERT INTO sale_offer_attempt (ip_hash, attempted_at) VALUES (:ip, :now)
        ');
        $statement->execute(['ip' => self::hash($ip), 'now' => $this->clock->now()->format(DATE_ATOM)]);
    }

    private static function hash(string $ip): string
    {
        return hash('sha256', $ip);
    }
}
