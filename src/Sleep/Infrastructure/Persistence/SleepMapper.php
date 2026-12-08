<?php

declare(strict_types=1);

namespace App\Sleep\Infrastructure\Persistence;

use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepStatus;
use DateTimeImmutable;
use DateTimeZone;

// Translates between the Sleep aggregate and its table row. The only place that
// knows both sides: the domain never sees SleepRecord, Doctrine never sees Sleep.
final class SleepMapper
{
    public function toRecord(Sleep $sleep): SleepRecord
    {
        return new SleepRecord(
            $sleep->id()->value,
            self::utc($sleep->bedtime()),
            self::statusToColumn($sleep->status()),
            $sleep->wakeUp() === null ? null : self::utc($sleep->wakeUp()),
        );
    }

    // Copies the sleep's current state onto a record that is already stored.
    public function updateRecord(SleepRecord $record, Sleep $sleep): void
    {
        $record->bedtime = self::utc($sleep->bedtime());
        $record->status = self::statusToColumn($sleep->status());
        $record->wakeUp = $sleep->wakeUp() === null ? null : self::utc($sleep->wakeUp());
    }

    public function toSleep(SleepRecord $record): Sleep
    {
        return Sleep::reconstitute(
            new SleepId($record->id),
            $record->bedtime,
            self::statusFromColumn($record->status),
            $record->wakeUp,
        );
    }

    private static function utc(DateTimeImmutable $time): DateTimeImmutable
    {
        return $time->setTimezone(new DateTimeZone('UTC'));
    }

    // Spelled out rather than taken from case names, so renaming a case in the
    // domain cannot silently change what is stored.
    private static function statusToColumn(SleepStatus $status): string
    {
        return match ($status) {
            SleepStatus::Open => 'open',
            SleepStatus::Completed => 'completed',
            SleepStatus::Abandoned => 'abandoned',
        };
    }

    private static function statusFromColumn(string $column): SleepStatus
    {
        return match ($column) {
            'open' => SleepStatus::Open,
            'completed' => SleepStatus::Completed,
            'abandoned' => SleepStatus::Abandoned,
        };
    }
}
