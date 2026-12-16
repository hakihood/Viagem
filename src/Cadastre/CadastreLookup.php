<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

/**
 * What the cadastre says about a parcel, for the admin only (ADR 0004).
 *
 * @phpstan-type Plomb array{type: string, number: int, year: int, office: int}
 */
final readonly class CadastreLookup
{
    /**
     * @param list<Plomb> $plombs the řízení in which the parcel is affected by a change of rights (rizeniPlomby)
     * @param string|null $dataAsOf when the data of the cadastre were current, as the API states it (aktualnostDatK)
     */
    public function __construct(
        public CadastreStatus $status,
        public ?int $ownershipSheet = null,
        public array $plombs = [],
        public ?string $dataAsOf = null,
        public ApiCalls $calls = new ApiCalls(),
    ) {}

    public function withCallLimit(?int $limit): self
    {
        return new self(
            $this->status,
            $this->ownershipSheet,
            $this->plombs,
            $this->dataAsOf,
            new ApiCalls($this->calls->made, $limit, $this->calls->madeAt),
        );
    }

    public function withCallsReadAt(string $time): self
    {
        return new self(
            $this->status,
            $this->ownershipSheet,
            $this->plombs,
            $this->dataAsOf,
            new ApiCalls($this->calls->made, $this->calls->limit, $time),
        );
    }
}
