<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Application\AbandonSleep;
use App\Sleep\Application\AbandonSleepHandler;
use App\Sleep\Application\SleepNotFound;
use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepStatus;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use App\Sleep\PublicEvents\SleepAbandonedEvent;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AbandonSleepHandlerTest extends TestCase
{
    // Test 12 (AbandonSleep). A sleep id that does not exist is refused.
    public function test_abandoning_a_sleep_that_does_not_exist_is_refused(): void
    {
        $handler = new AbandonSleepHandler(new InMemorySleepRepository(), new FakeSleepEventPublisher());

        $this->expectException(SleepNotFound::class);

        $handler(new AbandonSleep(new SleepId('no-such-sleep')));
    }

    // Test 14. AbandonSleep for an open sleep abandons it and saves it.
    public function test_abandoning_an_open_sleep_abandons_it_and_saves_it(): void
    {
        $repository = new InMemorySleepRepository();
        $id = $repository->nextIdentity();
        $repository->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30')));
        $handler = new AbandonSleepHandler($repository, new FakeSleepEventPublisher());

        $handler(new AbandonSleep($id));

        self::assertSame(SleepStatus::Abandoned, $repository->byId($id)->status());
    }

    // Slice 3, step 3. AbandonSleep for an open sleep publishes exactly one SleepAbandonedEvent.
    public function test_abandoning_an_open_sleep_publishes_one_sleep_abandoned_event(): void
    {
        $repository = new InMemorySleepRepository();
        $id = $repository->nextIdentity();
        $repository->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30:00+09:00')));
        $publisher = new FakeSleepEventPublisher();
        $handler = new AbandonSleepHandler($repository, $publisher);

        $handler(new AbandonSleep($id));

        self::assertEquals(
            [new SleepAbandonedEvent($id->value, '2026-12-06T23:30:00+09:00')],
            $publisher->published,
        );
    }
}
