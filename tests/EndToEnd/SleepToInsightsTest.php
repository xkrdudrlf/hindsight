<?php

declare(strict_types=1);

namespace App\Tests\EndToEnd;

use App\Insights\Domain\AbandonedSleepsRepository;
use App\Sleep\Application\AbandonSleep;
use App\Sleep\Application\AbandonSleepHandler;
use App\Sleep\Application\CompleteSleep;
use App\Sleep\Application\CompleteSleepHandler;
use App\Sleep\Application\StartSleep;
use App\Sleep\Application\StartSleepHandler;
use App\Tests\Support\DatabaseTestCase;
use DateTimeImmutable;

// Sleep and Insights wired together by the real container: PostgreSQL, the real
// publisher, event.bus and Insights' listener. Nothing is faked.
final class SleepToInsightsTest extends DatabaseTestCase
{
    // Slice 3, step 6. Abandoning a sleep through the real AbandonSleepHandler makes Insights count it; starting and completing leave the count at zero.
    public function test_insights_counts_only_the_sleep_that_was_abandoned(): void
    {
        $container = self::getContainer();
        $start = $container->get(StartSleepHandler::class);
        $complete = $container->get(CompleteSleepHandler::class);
        $abandon = $container->get(AbandonSleepHandler::class);
        $insights = $container->get(AbandonedSleepsRepository::class);

        $completedId = $start(new StartSleep(new DateTimeImmutable('2026-12-06 23:30+09:00')));
        self::assertSame(0, $insights->get()->count(), 'Starting a sleep must not count as abandoned.');

        $complete(new CompleteSleep($completedId, new DateTimeImmutable('2026-12-07 07:00+09:00')));
        self::assertSame(0, $insights->get()->count(), 'Completing a sleep must not count as abandoned.');

        $abandonedId = $start(new StartSleep(new DateTimeImmutable('2026-12-07 23:45+09:00')));
        $abandon(new AbandonSleep($abandonedId));
        self::assertSame(1, $insights->get()->count());
    }
}
