<?php

declare(strict_types=1);

namespace Viagem\Offers;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Viagem\Kernel\Json;

/**
 * POST /api/offers: a majitel offers parcels for sale. Answers with the private
 * deletion token, which only the majitel ever sees.
 */
final readonly class SubmitOfferHandler implements RequestHandlerInterface
{
    public function __construct(
        private SaleOffers $offers,
        private SubmissionLimit $limit,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $body = Json::body($request) ?? [];

        // People never see the honeypot field, so only a bot fills it in. It gets the
        // same answer as a person, with a token that deletes nothing.
        if (($body['website'] ?? '') !== '') {
            return Json::response(['deletionToken' => bin2hex(random_bytes(32))], 201);
        }

        $ip = self::clientIp($request);
        if (!$this->limit->claim($ip)) {
            return Json::response(['error' => 'too_many_offers'], 429);
        }

        $submission = SaleOfferForm::read($body, $this->offers);
        if (is_array($submission)) {
            $this->limit->release($ip);

            return Json::response(['error' => 'invalid', 'fields' => $submission], 422);
        }

        $token = $this->offers->submit($submission);

        return Json::response(['deletionToken' => $token], 201);
    }

    /**
     * FrankenPHP serves the app with no proxy in front, so the peer address is the client's.
     */
    private static function clientIp(ServerRequestInterface $request): string
    {
        $ip = $request->getServerParams()['REMOTE_ADDR'] ?? '';

        return is_string($ip) ? $ip : '';
    }
}
