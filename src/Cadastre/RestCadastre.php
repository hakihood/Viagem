<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

use Override;

/**
 * The gateway with an API key: the list vlastnictví number and the plomby of a parcel from
 * the cadastre REST API, kept for 24 hours. A parcel is looked up by its RÚIAN id and, when
 * the API does not know that id, by katastrální území and parcelní číslo.
 */
final readonly class RestCadastre implements CadastreGateway
{
    public function __construct(
        private CadastreApi $api,
        private CadastreCache $cache,
        private LinkOnlyCadastre $links = new LinkOnlyCadastre(),
    ) {}

    #[Override]
    public function links(int $parcelId): CadastreLinks
    {
        return $this->links->links($parcelId);
    }

    #[Override]
    public function lookup(ParcelIdentity $parcel): CadastreLookup
    {
        $cached = $this->cache->lookup($parcel->id);
        if ($cached instanceof CadastreLookup) {
            return $cached->withCallLimit($this->cache->callLimit());
        }

        $answer = $this->api->get(sprintf('Parcely/%d', $parcel->id));
        $lookup = $answer['status'] === 404
            ? ParcelAnswer::ofSearch($this->api->get('Parcely/Vyhledani', self::naturalIdentity($parcel)))->lookup()
            : ParcelAnswer::ofId($answer)->lookup();
        if (!$lookup->status->isDefinite()) {
            return $lookup;
        }

        $keptAt = $this->cache->keepLookup($parcel->id, $lookup);

        return $lookup->withCallsReadAt($keptAt)->withCallLimit($this->callLimit());
    }

    /**
     * @return array<string, int|string> the query of Parcely/Vyhledani
     */
    private static function naturalIdentity(ParcelIdentity $parcel): array
    {
        $query = [
            'KodKatastralnihoUzemi' => $parcel->cadastralAreaCode,
            'TypParcely' => 'PKN',
            'DruhCislovaniParcely' => $parcel->numberingType,
            'KmenoveCisloParcely' => $parcel->number,
        ];
        if ($parcel->subdivision !== null) {
            $query['PoddeleniCislaParcely'] = $parcel->subdivision;
        }

        return $query;
    }

    /**
     * The limit of calls of the key, asked once a day.
     */
    private function callLimit(): ?int
    {
        $limit = $this->cache->callLimit();
        if ($limit !== null) {
            return $limit;
        }
        $answer = $this->api->get('AplikacniSluzby/StavUctu');
        $limit = $answer['status'] === 200 ? ApiValue::integer($answer['body']['limitVolani'] ?? null) : null;
        if ($limit !== null) {
            $this->cache->keepCallLimit($limit);
        }

        return $limit;
    }
}
