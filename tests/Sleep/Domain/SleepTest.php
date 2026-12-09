<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Domain;

use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepAbandoned;
use App\Sleep\Domain\SleepAlreadyCompleted;
use App\Sleep\Domain\SleepCompleted;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepNotOpen;
use App\Sleep\Domain\SleepStarted;
use App\Sleep\Domain\SleepStatus;
use App\Sleep\Domain\WakeUpNotAfterBedtime;
use Closure;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SleepTest extends TestCase
{
    // Test 1. A new sleep starts as Open, with its bedtime and no wake-up yet.
    public function test_starting_a_sleep_gives_an_open_sleep_with_that_bedtime_and_no_wake_up(): void
    {
        $id = new SleepId('sleep-1');
        $bedtime = new DateTimeImmutable('2026-12-06 23:30');

        $sleep = Sleep::start($id, $bedtime);

        self::assertEquals($id, $sleep->id());
        self::assertSame(SleepStatus::Open, $sleep->status());
        self::assertEquals($bedtime, $sleep->bedtime());
        self::assertNull($sleep->wakeUp());
    }

    // Test 2. Open -> Completed. Duration is worked out from bedtime and wake-up, never stored.
    public function test_completing_an_open_sleep_with_a_later_wake_up_gives_a_completed_sleep_with_its_duration(): void
    {
        $sleep = Sleep::start(new SleepId('sleep-1'), new DateTimeImmutable('2026-12-06 23:30'));
        $wakeUp = new DateTimeImmutable('2026-12-07 07:00');

        $sleep->complete($wakeUp);

        self::assertSame(SleepStatus::Completed, $sleep->status());
        self::assertEquals($wakeUp, $sleep->wakeUp());
        self::assertSame(450, $sleep->durationInMinutes());
    }

    // Test 3. Rule 2: wake-up must be after bedtime. Equal or earlier is refused.
    #[DataProvider('wakeUpsNotAfterBedtime')]
    public function test_completing_with_a_wake_up_that_is_not_after_bedtime_is_refused(string $wakeUp): void
    {
        $sleep = Sleep::start(new SleepId('sleep-1'), new DateTimeImmutable('2026-12-06 23:30'));

        $this->expectException(WakeUpNotAfterBedtime::class);

        $sleep->complete(new DateTimeImmutable($wakeUp));
    }

    // Test 4. Open -> Abandoned. Rule 3: only a completed sleep has a duration.
    public function test_abandoning_an_open_sleep_gives_an_abandoned_sleep_with_no_duration(): void
    {
        $sleep = Sleep::start(new SleepId('sleep-1'), new DateTimeImmutable('2026-12-06 23:30'));

        $sleep->abandon();

        self::assertSame(SleepStatus::Abandoned, $sleep->status());
        self::assertNull($sleep->durationInMinutes());
    }

    // Test 5. Abandoned -> Completed: Tom later remembers the wake-up time.
    public function test_completing_an_abandoned_sleep_with_a_valid_wake_up_gives_a_completed_sleep_with_its_duration(): void
    {
        $sleep = Sleep::start(new SleepId('sleep-1'), new DateTimeImmutable('2026-12-06 23:30'));
        $sleep->abandon();
        $wakeUp = new DateTimeImmutable('2026-12-07 06:30');

        $sleep->complete($wakeUp);

        self::assertSame(SleepStatus::Completed, $sleep->status());
        self::assertEquals($wakeUp, $sleep->wakeUp());
        self::assertSame(420, $sleep->durationInMinutes());
    }

    // Test 6. Completed is final: completing an already completed sleep is refused.
    public function test_completing_an_already_completed_sleep_is_refused(): void
    {
        $sleep = Sleep::start(new SleepId('sleep-1'), new DateTimeImmutable('2026-12-06 23:30'));
        $sleep->complete(new DateTimeImmutable('2026-12-07 07:00'));

        $this->expectException(SleepAlreadyCompleted::class);

        $sleep->complete(new DateTimeImmutable('2026-12-07 08:00'));
    }

    // Test 7. Only an open sleep can be abandoned. Completed or already abandoned is refused.
    #[DataProvider('sleepsThatAreNotOpen')]
    public function test_abandoning_a_sleep_that_is_not_open_is_refused(Closure $endTheSleep): void
    {
        $sleep = Sleep::start(new SleepId('sleep-1'), new DateTimeImmutable('2026-12-06 23:30'));
        $endTheSleep($sleep);

        $this->expectException(SleepNotOpen::class);

        $sleep->abandon();
    }

    // Test 8. Each accepted change records its matching event. A refused change records nothing.
    /** @param list<object> $expectedEvents */
    #[DataProvider('changesAndTheirEvents')]
    public function test_each_accepted_change_records_its_event_and_a_refused_change_records_nothing(
        Closure $changeTheSleep,
        array $expectedEvents,
    ): void {
        $sleep = Sleep::start(new SleepId('sleep-1'), new DateTimeImmutable('2026-12-06 23:30'));

        $changeTheSleep($sleep);

        self::assertEquals($expectedEvents, $sleep->recordedEvents());
    }

    // Slice 2, step 2. Reconstituting a stored sleep restores any of the three states and records no events.
    #[DataProvider('storedSleeps')]
    public function test_reconstituting_a_sleep_restores_its_state_and_records_no_events(
        SleepStatus $status,
        ?DateTimeImmutable $wakeUp,
    ): void {
        $id = new SleepId('sleep-1');
        $bedtime = new DateTimeImmutable('2026-12-06 23:30');

        $sleep = Sleep::reconstitute($id, $bedtime, $status, $wakeUp);

        self::assertEquals($id, $sleep->id());
        self::assertEquals($bedtime, $sleep->bedtime());
        self::assertSame($status, $sleep->status());
        self::assertEquals($wakeUp, $sleep->wakeUp());
        self::assertSame([], $sleep->recordedEvents());
    }

    // Slice 3, step 1. pullRecordedEvents() hands over the recorded events and empties them, so they can never be published twice.
    public function test_pulling_recorded_events_returns_them_once_and_then_nothing(): void
    {
        $id = new SleepId('sleep-1');
        $bedtime = new DateTimeImmutable('2026-12-06 23:30');
        $sleep = Sleep::start($id, $bedtime);
        $sleep->abandon();

        self::assertEquals(
            [new SleepStarted($id, $bedtime), new SleepAbandoned($id, $bedtime)],
            $sleep->pullRecordedEvents(),
        );
        self::assertSame([], $sleep->pullRecordedEvents());
        self::assertSame([], $sleep->recordedEvents());
    }

    /** @return iterable<string, array{SleepStatus, ?DateTimeImmutable}> */
    public static function storedSleeps(): iterable
    {
        yield 'open' => [SleepStatus::Open, null];
        yield 'completed' => [SleepStatus::Completed, new DateTimeImmutable('2026-12-07 07:00')];
        yield 'abandoned' => [SleepStatus::Abandoned, null];
    }

    /** @return iterable<string, array{string}> */
    public static function wakeUpsNotAfterBedtime(): iterable
    {
        yield 'before bedtime' => ['2026-12-06 22:00'];
        yield 'equal to bedtime' => ['2026-12-06 23:30'];
    }

    /** @return iterable<string, array{Closure(Sleep): void}> */
    public static function sleepsThatAreNotOpen(): iterable
    {
        yield 'completed' => [static fn (Sleep $sleep) => $sleep->complete(new DateTimeImmutable('2026-12-07 07:00'))];
        yield 'already abandoned' => [static fn (Sleep $sleep) => $sleep->abandon()];
    }

    /** @return iterable<string, array{Closure(Sleep): void, list<object>}> */
    public static function changesAndTheirEvents(): iterable
    {
        $id = new SleepId('sleep-1');
        $bedtime = new DateTimeImmutable('2026-12-06 23:30');
        $wakeUp = new DateTimeImmutable('2026-12-07 07:00');

        yield 'started' => [
            static fn (Sleep $sleep) => null,
            [new SleepStarted($id, $bedtime)],
        ];
        yield 'completed' => [
            static fn (Sleep $sleep) => $sleep->complete($wakeUp),
            [new SleepStarted($id, $bedtime), new SleepCompleted($id, $bedtime, $wakeUp)],
        ];
        yield 'abandoned' => [
            static fn (Sleep $sleep) => $sleep->abandon(),
            [new SleepStarted($id, $bedtime), new SleepAbandoned($id, $bedtime)],
        ];
        yield 'completed after being abandoned' => [
            static function (Sleep $sleep) use ($wakeUp): void {
                $sleep->abandon();
                $sleep->complete($wakeUp);
            },
            [new SleepStarted($id, $bedtime), new SleepAbandoned($id, $bedtime), new SleepCompleted($id, $bedtime, $wakeUp)],
        ];
        yield 'refused completion records nothing' => [
            static fn (Sleep $sleep) => self::refused(static fn () => $sleep->complete(new DateTimeImmutable('2026-12-06 22:00'))),
            [new SleepStarted($id, $bedtime)],
        ];
        yield 'refused abandoning records nothing' => [
            static function (Sleep $sleep) use ($wakeUp): void {
                $sleep->complete($wakeUp);
                self::refused(static fn () => $sleep->abandon());
            },
            [new SleepStarted($id, $bedtime), new SleepCompleted($id, $bedtime, $wakeUp)],
        ];
    }

    private static function refused(Closure $change): void
    {
        try {
            $change();
        } catch (DomainException) {
            return;
        }

        self::fail('Expected the change to be refused.');
    }
}
