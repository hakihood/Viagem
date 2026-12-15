<?php

declare(strict_types=1);

namespace Viagem\Offers;

/**
 * A nabídka k prodeji as the majitel submitted it, checked by SubmitOfferHandler.
 */
final readonly class SaleOfferSubmission
{
    /**
     * @param non-empty-list<array{id: int, share: OwnershipShare|null}> $parcels
     */
    public function __construct(
        public array $parcels,
        public string $name,
        public ?string $email,
        public ?string $phone,
        public string $consentVersion,
    ) {}
}
