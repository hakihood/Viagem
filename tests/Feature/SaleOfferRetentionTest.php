<?php

declare(strict_types=1);

use Viagem\Tests\Support\FrozenClock;
use Viagem\Tests\Support\TestApp;

it('purges offers submitted more than 12 months ago', function (): void {
    $clock = new FrozenClock('2025-12-14T09:00:00+01:00');
    $app = TestApp::bootWithParcels($clock);
    $old = deletion_token(submit_offer($app, offer()));
    $clock->set('2025-12-15T11:00:00+01:00');
    $recent = deletion_token(submit_offer($app, offer(), ip: '203.0.113.11'));

    $clock->set('2026-12-15T10:00:00+01:00');
    $output = TestApp::run($app, ['command' => 'offers:purge']);

    expect($output)->toContain('Purged 1 sale offer');
    expect(delete_offer($app, $old)->getStatusCode())->toBe(404);
    expect(delete_offer($app, $recent)->getStatusCode())->toBe(204);
});

it('runs the purge every day in the scheduler', function (): void {
    $crontab = (string) file_get_contents(__DIR__ . '/../../docker/scheduler/crontab');

    expect($crontab)->toMatch('~^\d+ \d+ \* \* \* php /app/bin/console offers:purge$~m');
});
