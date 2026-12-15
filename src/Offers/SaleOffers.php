<?php

declare(strict_types=1);

namespace Viagem\Offers;

use DateTimeImmutable;
use PDO;
use SensitiveParameter;
use Viagem\Kernel\Clock;

/**
 * The stored nabídky k prodeji.
 */
final readonly class SaleOffers
{
    public function __construct(
        private PDO $pdo,
        private Clock $clock,
    ) {}

    /**
     * @param list<int> $ids RÚIAN ids
     * @return list<int> those of them that are not parcels we know
     */
    public function unknownParcels(array $ids): array
    {
        $statement = $this->pdo->prepare('
            SELECT i.id FROM unnest(CAST(:ids AS bigint[])) AS i (id)
            WHERE NOT EXISTS (SELECT 1 FROM parcel p WHERE p.id = i.id)
        ');
        $statement->execute(['ids' => '{' . implode(',', $ids) . '}']);

        return array_values(array_map(static fn(mixed $id): int => is_numeric($id)
            ? (int) $id
            : 0, $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /**
     * @return string the private deletion token, shown to the majitel once
     */
    public function submit(SaleOfferSubmission $offer): string
    {
        $token = bin2hex(random_bytes(32));

        $this->pdo->beginTransaction();
        $statement = $this->pdo->prepare('
            INSERT INTO sale_offer (submitted_at, name, email, phone, consent_version, deletion_token_hash)
            VALUES (:submitted_at, :name, :email, :phone, :consent_version, :token_hash)
            RETURNING id
        ');
        $statement->execute([
            'submitted_at' => $this->clock->now()->format(DATE_ATOM),
            'name' => $offer->name,
            'email' => $offer->email,
            'phone' => $offer->phone,
            'consent_version' => $offer->consentVersion,
            'token_hash' => self::hash($token),
        ]);
        $id = $statement->fetchColumn();

        $parcel = $this->pdo->prepare('
            INSERT INTO sale_offer_parcel (offer_id, position, parcel_id, share_numerator, share_denominator)
            VALUES (:offer_id, :position, :parcel_id, :numerator, :denominator)
        ');
        foreach ($offer->parcels as $position => ['id' => $parcelId, 'share' => $share]) {
            $parcel->execute([
                'offer_id' => $id,
                'position' => $position,
                'parcel_id' => $parcelId,
                'numerator' => $share?->numerator,
                'denominator' => $share?->denominator,
            ]);
        }
        $this->pdo->commit();

        return $token;
    }

    /**
     * @return bool whether an offer had this token
     */
    public function deleteWithToken(#[SensitiveParameter] string $token): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM sale_offer WHERE deletion_token_hash = :hash');
        $statement->execute(['hash' => self::hash($token)]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return bool whether the offer existed
     */
    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM sale_offer WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return int how many offers were submitted before the time and are now gone
     */
    public function purgeSubmittedBefore(DateTimeImmutable $time): int
    {
        $statement = $this->pdo->prepare('DELETE FROM sale_offer WHERE submitted_at < :time');
        $statement->execute(['time' => $time->format(DATE_ATOM)]);

        return $statement->rowCount();
    }

    private static function hash(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}
