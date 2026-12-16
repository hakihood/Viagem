<?php

declare(strict_types=1);

namespace Viagem\Offers;

use DateInterval;
use PDO;
use Viagem\Kernel\Clock;

/**
 * The rate limit on offers per IP address, without cookies or third parties.
 * Only a hash of the address is stored, and only for the length of the window. Every claim
 * forgets the expired hashes, and the nightly offers:purge does it when nobody submits.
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

    /**
     * Takes one place in the window for the address, or says there is none left. The check and
     * the insert happen under a lock of the address, so parallel requests cannot all pass.
     */
    public function claim(string $ip): bool
    {
        $hash = self::hash($ip);

        $this->pdo->beginTransaction();
        $this->pdo->prepare('SELECT pg_advisory_xact_lock(hashtextextended(:hash, 0))')->execute(['hash' => $hash]);
        $this->forgetExpired();

        $count = $this->pdo->prepare('SELECT count(*) FROM sale_offer_attempt WHERE ip_hash = :ip');
        $count->execute(['ip' => $hash]);
        $allowed = (int) $count->fetchColumn() < self::OFFERS;

        if ($allowed) {
            $this->pdo
                ->prepare('INSERT INTO sale_offer_attempt (ip_hash, attempted_at) VALUES (:ip, :now)')
                ->execute(['ip' => $hash, 'now' => $this->clock->now()->format(DATE_ATOM)]);
        }
        $this->pdo->commit();

        return $allowed;
    }

    /**
     * Gives back the place of an offer that was turned down as invalid.
     */
    public function release(string $ip): void
    {
        $this->pdo
            ->prepare('
            DELETE FROM sale_offer_attempt WHERE ctid = (
                SELECT ctid FROM sale_offer_attempt WHERE ip_hash = :ip ORDER BY attempted_at DESC LIMIT 1
            )
        ')
            ->execute(['ip' => self::hash($ip)]);
    }

    /**
     * @return int how many hashes were past the window and are now gone
     */
    public function forgetExpired(): int
    {
        $since = $this->clock->now()->sub(new DateInterval(self::WINDOW));
        $forget = $this->pdo->prepare('DELETE FROM sale_offer_attempt WHERE attempted_at <= :since');
        $forget->execute(['since' => $since->format(DATE_ATOM)]);

        return $forget->rowCount();
    }

    private static function hash(string $ip): string
    {
        return hash('sha256', $ip);
    }
}
