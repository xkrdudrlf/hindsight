<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure\Persistence;

use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepStatus;
use App\Sleep\Infrastructure\Persistence\SleepMapper;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SleepMapperTest extends TestCase
{
    // Slice 2, step 6. Every status, with and without a wake-up, survives Sleep -> SleepRecord -> Sleep, and the record holds UTC times and the stored status word.
    #[DataProvider('sleepsInEveryState')]
    public function test_a_sleep_survives_the_round_trip_through_its_record(
        SleepStatus $status,
        ?DateTimeImmutable $wakeUp,
        string $statusColumn,
        ?string $wakeUpColumnInUtc,
    ): void {
        $mapper = new SleepMapper();
        $sleep = Sleep::reconstitute(
            new SleepId('0193a8c0-0000-7000-8000-000000000001'),
            new DateTimeImmutable('2026-12-06 23:30:00+09:00'),
            $status,
            $wakeUp,
        );

        $record = $mapper->toRecord($sleep);
        $back = $mapper->toSleep($record);

        self::assertSame('0193a8c0-0000-7000-8000-000000000001', $record->id);
        self::assertSame('2026-12-06 14:30:00 UTC', $record->bedtime->format('Y-m-d H:i:s T'));
        self::assertSame($statusColumn, $record->status);
        self::assertSame($wakeUpColumnInUtc, $record->wakeUp?->format('Y-m-d H:i:s T'));

        self::assertEquals($sleep->id(), $back->id());
        self::assertEquals($sleep->bedtime(), $back->bedtime());
        self::assertSame($status, $back->status());
        self::assertEquals($wakeUp, $back->wakeUp());
        self::assertSame([], $back->recordedEvents());
    }

    /** @return iterable<string, array{SleepStatus, ?DateTimeImmutable, string, ?string}> */
    public static function sleepsInEveryState(): iterable
    {
        yield 'open, no wake-up' => [SleepStatus::Open, null, 'open', null];
        yield 'completed, with wake-up' => [SleepStatus::Completed, new DateTimeImmutable('2026-12-07 07:00:00+09:00'), 'completed', '2026-12-06 22:00:00 UTC'];
        yield 'abandoned, no wake-up' => [SleepStatus::Abandoned, null, 'abandoned', null];
    }
}
