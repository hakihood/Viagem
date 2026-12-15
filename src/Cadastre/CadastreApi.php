<?php

declare(strict_types=1);

namespace Viagem\Cadastre;

use SensitiveParameter;

/**
 * HTTP access to the ČÚZK cadastre REST API (https://api-kn.cuzk.gov.cz). The API key goes in
 * the ApiKey header and nowhere else: it must not leave the server (terms of the API).
 */
final readonly class CadastreApi
{
    /**
     * @param string $url the base URL, without /api/v1
     * @param float $timeout seconds to wait for a whole answer
     */
    public function __construct(
        private string $url,
        #[SensitiveParameter]
        private string $key,
        private float $timeout,
    ) {}

    /**
     * @param string $path below /api/v1/, for example "Parcely/1753233604"
     * @param array<string, int|string> $query
     * @return array{status: int, body: array<mixed>|null} status 0 when no answer came in time
     */
    public function get(string $path, array $query = []): array
    {
        $url = sprintf('%s/api/v1/%s', rtrim($this->url, '/'), $path);
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        $request = curl_init($url);
        if ($request === false) {
            return ['status' => 0, 'body' => null];
        }
        curl_setopt_array($request, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['ApiKey: ' . $this->key, 'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT_MS => (int) ($this->timeout * 1000),
            CURLOPT_TIMEOUT_MS => (int) ($this->timeout * 1000),
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($request);
        if (!is_string($body)) {
            return ['status' => 0, 'body' => null];
        }
        $decoded = json_decode($body, associative: true);

        return [
            'status' => curl_getinfo($request, CURLINFO_RESPONSE_CODE),
            'body' => is_array($decoded) ? $decoded : null,
        ];
    }
}
