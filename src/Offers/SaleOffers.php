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
    /** The time of submission in UTC as ISO 8601. */
    private const string SUBMITTED_AT = "to_char(o.submitted_at AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"+00:00\"')";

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
     * @return list<array<string, mixed>> every offer, newest first, with the total výměra of its parcels
     */
    public function list(): array
    {
        $statement = $this->pdo->prepare(sprintf("
            SELECT coalesce(json_agg(json_build_object(
                'id', o.id,
                'submittedAt', %s,
                'name', o.name,
                'email', o.email,
                'phone', o.phone,
                'parcelCount', (SELECT count(*) FROM sale_offer_parcel op WHERE op.offer_id = o.id),
                'area', (
                    SELECT sum(p.area) FROM sale_offer_parcel op JOIN parcel p ON p.id = op.parcel_id
                    WHERE op.offer_id = o.id
                )
            ) ORDER BY o.submitted_at DESC, o.id DESC), '[]')
            FROM sale_offer o
        ", self::SUBMITTED_AT));
        $statement->execute();

        /** @var list<array<string, mixed>> */
        return json_decode(strval($statement->fetchColumn()), associative: true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * A parcel the cadastre cancelled since the offer keeps its id, with null for what we no longer know.
     *
     * @return array<string, mixed>|null the offer with its parcels in the order the majitel listed them
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(sprintf("
            SELECT json_build_object(
                'id', o.id,
                'submittedAt', %s,
                'name', o.name,
                'email', o.email,
                'phone', o.phone,
                'consentVersion', o.consent_version,
                'parcels', (
                    SELECT json_agg(json_build_object(
                        'id', op.parcel_id,
                        'number', p.label,
                        'cadastralArea', ca.name,
                        'area', p.area,
                        'share', CASE WHEN op.share_numerator IS NOT NULL
                            THEN op.share_numerator || '/' || op.share_denominator END
                    ) ORDER BY op.position)
                    FROM sale_offer_parcel op
                    LEFT JOIN parcel p ON p.id = op.parcel_id
                    LEFT JOIN cadastral_area ca ON ca.code = p.cadastral_area_code
                    WHERE op.offer_id = o.id
                ),
                'bounds', (
                    SELECT json_build_array(ST_XMin(e), ST_YMin(e), ST_XMax(e), ST_YMax(e))
                    FROM (
                        SELECT box2d(ST_Transform(ST_Collect(p.geom), 4326)) AS e
                        FROM sale_offer_parcel op JOIN parcel p ON p.id = op.parcel_id
                        WHERE op.offer_id = o.id
                    ) AS extent
                    WHERE e IS NOT NULL
                )
            )
            FROM sale_offer o
            WHERE o.id = :id
        ", self::SUBMITTED_AT));
        $statement->execute(['id' => $id]);
        $json = $statement->fetchColumn();
        if (!is_string($json)) {
            return null;
        }

        /** @var array<string, mixed> $offer */
        $offer = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);

        return $offer;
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
