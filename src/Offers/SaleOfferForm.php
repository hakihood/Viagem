<?php

declare(strict_types=1);

namespace Viagem\Offers;

/**
 * Reads a submitted nabídka k prodeji and names the fields that are wrong.
 */
final class SaleOfferForm
{
    /**
     * @param array<array-key, mixed> $body
     * @return SaleOfferSubmission|list<string> the submission, or the names of the invalid fields
     */
    public static function read(array $body, SaleOffers $offers): SaleOfferSubmission|array
    {
        $parcels = OfferedParcels::read($body['parcels'] ?? null, $offers);
        $name = FormField::text($body, 'name', maxLength: 200);
        $contact = Contact::read(
            FormField::text($body, 'email', maxLength: 254),
            FormField::text($body, 'phone', maxLength: 40),
        );
        $consentVersion = FormField::text($body, 'consentVersion', maxLength: 32);
        $consented = ($body['consent'] ?? null) === true && $consentVersion !== null;

        if (is_array($parcels) && $name !== null && $contact instanceof Contact && $consented) {
            return new SaleOfferSubmission($parcels, $name, $contact->email, $contact->phone, $consentVersion);
        }

        return [
            ...(is_string($parcels) ? [$parcels] : []),
            ...($name === null ? ['name'] : []),
            ...(is_array($contact) ? $contact : []),
            ...($consented ? [] : ['consent']),
        ];
    }
}
