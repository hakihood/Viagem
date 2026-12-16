<?php

declare(strict_types=1);

namespace Viagem\Offers;

use Closure;
use DateInterval;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Viagem\Kernel\Clock;

/**
 * Deletes the nabídky k prodeji past the retention period, and the IP address hashes past the
 * window of the rate limit, whether anyone submitted since or not. Run every night by the scheduler.
 */
#[AsCommand(
    name: 'offers:purge',
    description: 'Delete sale offers submitted more than 12 months ago and expired IP address hashes',
)]
final class PurgeCommand extends Command
{
    public const string RETENTION = 'P12M';

    /**
     * @param Closure(): SaleOffers $offers
     * @param Closure(): SubmissionLimit $limit
     */
    public function __construct(
        private readonly Closure $offers,
        private readonly Closure $limit,
        private readonly Clock $clock,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $before = $this->clock->now()->sub(new DateInterval(self::RETENTION));
        $purged = ($this->offers)()->purgeSubmittedBefore($before);

        $output->writeln(sprintf('Purged %d sale offer(s) submitted before %s.', $purged, $before->format(DATE_ATOM)));
        $output->writeln(sprintf(
            'Forgot %d IP address hash(es) past the rate limit window.',
            ($this->limit)()->forgetExpired(),
        ));

        return self::SUCCESS;
    }
}
