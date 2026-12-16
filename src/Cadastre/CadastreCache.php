<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

use DateInterval;
use DateTimeImmutable;
use PDO;
use Viagem\Kernel\Clock;

/**
 * Lookups and the call limit of the API key, kept for 24 hours.
 *
 * @phpstan-import-type Plomb from CadastreLookup
 */
final readonly class CadastreCache
{
    public const string LIFETIME = 'PT24H';

    public function __construct(
        private PDO $pdo,
        private Clock $clock,
    ) {}

    public function lookup(int $parcelId): ?CadastreLookup
    {
        $statement = $this->pdo->prepare('
            SELECT result, fetched_at FROM cadastre_lookup WHERE parcel_id = :id AND fetched_at > :since
        ');
        $statement->execute(['id' => $parcelId, 'since' => $this->since()]);
        /** @var array{result: string, fetched_at: string}|false $stored */
        $stored = $statement->fetch(PDO::FETCH_ASSOC);
        if ($stored === false) {
            return null;
        }
        $result = $stored['result'];
        /** @var array{status: string, ownershipSheet: int|null, plombs: list<Plomb>, callsMade: int|null, dataAsOf: string|null} $row */
        $row = json_decode($result, associative: true, flags: JSON_THROW_ON_ERROR);

        return new CadastreLookup(
            CadastreStatus::from($row['status']),
            $row['ownershipSheet'],
            $row['plombs'],
            $row['dataAsOf'],
            new ApiCalls($row['callsMade'], madeAt: new DateTimeImmutable($stored['fetched_at'])->format(DATE_ATOM)),
        );
    }

    /**
     * @return string the time it was kept
     */
    public function keepLookup(int $parcelId, CadastreLookup $lookup): string
    {
        $now = $this->clock->now()->format(DATE_ATOM);
        $this->pdo
            ->prepare('
            INSERT INTO cadastre_lookup (parcel_id, result, fetched_at) VALUES (:id, :result, :now)
            ON CONFLICT (parcel_id) DO UPDATE SET result = excluded.result, fetched_at = excluded.fetched_at
        ')
            ->execute([
                'id' => $parcelId,
                'result' => json_encode([
                    'status' => $lookup->status->value,
                    'ownershipSheet' => $lookup->ownershipSheet,
                    'plombs' => $lookup->plombs,
                    'callsMade' => $lookup->calls->made,
                    'dataAsOf' => $lookup->dataAsOf,
                ], JSON_THROW_ON_ERROR),
                'now' => $now,
            ]);

        return $now;
    }

    public function callLimit(): ?int
    {
        $statement = $this->pdo->prepare('SELECT call_limit FROM cadastre_account WHERE fetched_at > :since');
        $statement->execute(['since' => $this->since()]);
        $limit = $statement->fetchColumn();

        return is_int($limit) ? $limit : null;
    }

    public function keepCallLimit(int $limit): void
    {
        $this->pdo->prepare('
            INSERT INTO cadastre_account (call_limit, fetched_at) VALUES (:limit, :now)
            ON CONFLICT (id) DO UPDATE SET call_limit = excluded.call_limit, fetched_at = excluded.fetched_at
        ')->execute(['limit' => $limit, 'now' => $this->clock->now()->format(DATE_ATOM)]);
    }

    private function since(): string
    {
        return $this->clock->now()->sub(new DateInterval(self::LIFETIME))->format(DATE_ATOM);
    }
}
