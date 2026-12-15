<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * Reads an answer of Parcely/{id} or Parcely/Vyhledani as the specification describes it
 * (https://api-kn.cuzk.gov.cz/swagger/v1.0/swagger.json, schemas ParcelaVysledekZpracovani,
 * Parcela, LVDef and RizeniDef). Fields that are missing or of another type read as unknown.
 *
 */
final readonly class ParcelAnswer
{
    /**
     * @param array{status: int, body: array<mixed>|null} $answer
     * @param array<mixed>|null $parcel the Parcela of the answer, an empty array when none was found
     */
    private function __construct(
        private array $answer,
        private ?array $parcel,
    ) {}

    /**
     * @param array{status: int, body: array<mixed>|null} $answer of Parcely/{id}, whose data is one Parcela
     */
    public static function ofId(array $answer): self
    {
        $parcel = $answer['body']['data'] ?? null;

        return new self($answer, is_array($parcel) ? $parcel : null);
    }

    /**
     * @param array{status: int, body: array<mixed>|null} $answer of Parcely/Vyhledani, whose data is a list
     */
    public static function ofSearch(array $answer): self
    {
        $parcels = $answer['body']['data'] ?? null;
        $first = is_array($parcels) ? $parcels[0] ?? [] : null;

        return new self($answer, is_array($first) ? $first : null);
    }

    public function lookup(): CadastreLookup
    {
        $status = CadastreStatus::of($this->answer['status'], $this->parcel);
        if ($this->parcel === null || !$status->isDefinite()) {
            return new CadastreLookup($status);
        }

        return new CadastreLookup(
            $status,
            ApiValue::integer(ApiValue::list($this->parcel['lv'] ?? null)['cislo'] ?? null),
            Plombs::fromApi($this->parcel['rizeniPlomby'] ?? null),
            ApiValue::text($this->answer['body']['aktualnostDatK'] ?? null),
            new ApiCalls(ApiValue::integer($this->answer['body']['provedenoVolani'] ?? null)),
        );
    }
}
