<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Application\CompleteSleep;
use App\Sleep\Application\CompleteSleepHandler;
use App\Sleep\Application\SleepNotFound;
use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepStatus;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use App\Sleep\PublicEvents\SleepCompletedEvent;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CompleteSleepHandlerTest extends TestCase
{
    // Test 12 (CompleteSleep). A sleep id that does not exist is refused.
    public function test_completing_a_sleep_that_does_not_exist_is_refused(): void
    {
        $handler = new CompleteSleepHandler(new InMemorySleepRepository(), new FakeSleepEventPublisher());

        $this->expectException(SleepNotFound::class);

        $handler(new CompleteSleep(new SleepId('no-such-sleep'), new DateTimeImmutable('2026-12-07 07:00')));
    }

    // Test 13. CompleteSleep for an open sleep completes it and saves it.
    public function test_completing_an_open_sleep_completes_it_and_saves_it(): void
    {
        $repository = new InMemorySleepRepository();
        $id = $repository->nextIdentity();
        $repository->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30')));
        $handler = new CompleteSleepHandler($repository, new FakeSleepEventPublisher());
        $wakeUp = new DateTimeImmutable('2026-12-07 07:00');

        $handler(new CompleteSleep($id, $wakeUp));

        $sleep = $repository->byId($id);
        self::assertSame(SleepStatus::Completed, $sleep->status());
        self::assertEquals($wakeUp, $sleep->wakeUp());
    }

    // Slice 3, step 3. CompleteSleep for an open sleep publishes exactly one SleepCompletedEvent.
    public function test_completing_an_open_sleep_publishes_one_sleep_completed_event(): void
    {
        $repository = new InMemorySleepRepository();
        $id = $repository->nextIdentity();
        $repository->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30:00+09:00')));
        $publisher = new FakeSleepEventPublisher();
        $handler = new CompleteSleepHandler($repository, $publisher);
        $wakeUp = new DateTimeImmutable('2026-12-07 07:00:00+09:00');

        $handler(new CompleteSleep($id, $wakeUp));

        self::assertEquals(
            [new SleepCompletedEvent($id->value, '2026-12-06T23:30:00+09:00', '2026-12-07T07:00:00+09:00')],
            $publisher->published,
        );
    }

    // Slice 3, step 3. CompleteSleep for an abandoned sleep publishes exactly one SleepCompletedEvent.
    public function test_completing_an_abandoned_sleep_publishes_one_sleep_completed_event(): void
    {
        $repository = new InMemorySleepRepository();
        $id = $repository->nextIdentity();
        $sleep = Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30:00+09:00'));
        $sleep->abandon();
        $repository->save($sleep);
        $publisher = new FakeSleepEventPublisher();
        $handler = new CompleteSleepHandler($repository, $publisher);
        $wakeUp = new DateTimeImmutable('2026-12-07 07:00:00+09:00');

        $handler(new CompleteSleep($id, $wakeUp));

        self::assertEquals(
            [new SleepCompletedEvent($id->value, '2026-12-06T23:30:00+09:00', '2026-12-07T07:00:00+09:00')],
            $publisher->published,
        );
    }
}
