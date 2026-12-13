<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Application\AnotherSleepIsOpen;
use App\Sleep\Application\StartSleep;
use App\Sleep\Application\StartSleepHandler;
use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepStatus;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use App\Sleep\PublicEvents\SleepStartedEvent;
use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StartSleepHandlerTest extends TestCase
{
    // Test 9. StartSleep is accepted when no sleep is open, and the new open sleep is saved.
    public function test_starting_a_sleep_with_no_open_sleep_saves_a_new_open_sleep(): void
    {
        $repository = new InMemorySleepRepository();
        $handler = new StartSleepHandler($repository, new FakeSleepEventPublisher());
        $bedtime = new DateTimeImmutable('2026-12-06 23:30');

        $id = $handler(new StartSleep($bedtime));

        $sleep = $repository->byId($id);
        self::assertNotNull($sleep);
        self::assertSame(SleepStatus::Open, $sleep->status());
        self::assertEquals($bedtime, $sleep->bedtime());
    }

    // Test 10. Rule 1: only one open sleep at a time. StartSleep while a sleep is open is refused.
    public function test_starting_a_sleep_while_another_sleep_is_open_is_refused(): void
    {
        $handler = new StartSleepHandler(new InMemorySleepRepository(), new FakeSleepEventPublisher());
        $handler(new StartSleep(new DateTimeImmutable('2026-12-06 23:30')));

        $this->expectException(AnotherSleepIsOpen::class);

        $handler(new StartSleep(new DateTimeImmutable('2026-12-07 23:00')));
    }

    // Test 11. Rule 1: an abandoned or completed sleep does not block starting a new one.
    #[DataProvider('waysToEndThePreviousSleep')]
    public function test_starting_a_sleep_after_the_previous_one_ended_saves_a_new_open_sleep(Closure $endTheSleep): void
    {
        $repository = new InMemorySleepRepository();
        $handler = new StartSleepHandler($repository, new FakeSleepEventPublisher());
        $previous = $repository->byId($handler(new StartSleep(new DateTimeImmutable('2026-12-06 23:30'))));
        $endTheSleep($previous);
        $repository->save($previous);
        $bedtime = new DateTimeImmutable('2026-12-07 23:00');

        $id = $handler(new StartSleep($bedtime));

        $sleep = $repository->byId($id);
        self::assertNotEquals($previous->id(), $id);
        self::assertSame(SleepStatus::Open, $sleep->status());
        self::assertEquals($bedtime, $sleep->bedtime());
    }

    // Slice 3, step 3. StartSleep publishes exactly one SleepStartedEvent.
    public function test_starting_a_sleep_publishes_one_sleep_started_event(): void
    {
        $publisher = new FakeSleepEventPublisher();
        $handler = new StartSleepHandler(new InMemorySleepRepository(), $publisher);

        $id = $handler(new StartSleep(new DateTimeImmutable('2026-12-06 23:30:00+09:00')));

        self::assertEquals([new SleepStartedEvent($id->value, '2026-12-06T23:30:00+09:00')], $publisher->published);
    }

    /** @return iterable<string, array{Closure(Sleep): void}> */
    public static function waysToEndThePreviousSleep(): iterable
    {
        yield 'abandoned' => [static fn (Sleep $sleep) => $sleep->abandon()];
        yield 'completed' => [static fn (Sleep $sleep) => $sleep->complete(new DateTimeImmutable('2026-12-07 07:00'))];
    }
}
