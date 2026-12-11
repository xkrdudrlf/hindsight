<?php

declare(strict_types=1);

namespace App\Sleep\Application;

use App\Sleep\Domain\SleepAbandoned;
use App\Sleep\Domain\SleepCompleted;
use App\Sleep\Domain\SleepStarted;
use App\Sleep\PublicEvents\SleepAbandonedEvent;
use App\Sleep\PublicEvents\SleepCompletedEvent;
use App\Sleep\PublicEvents\SleepStartedEvent;
use DateTimeImmutable;
use DateTimeInterface;
use LogicException;

// Turns Sleep's internal domain events into the public events other contexts see,
// so Sleep can change its internals without breaking anyone.
final class PublicEventMapper
{
    public function toPublic(object $event): SleepStartedEvent|SleepCompletedEvent|SleepAbandonedEvent
    {
        return match (true) {
            $event instanceof SleepStarted => new SleepStartedEvent(
                $event->sleepId->value,
                self::iso($event->bedtime),
            ),
            $event instanceof SleepCompleted => new SleepCompletedEvent(
                $event->sleepId->value,
                self::iso($event->bedtime),
                self::iso($event->wakeUp),
            ),
            $event instanceof SleepAbandoned => new SleepAbandonedEvent(
                $event->sleepId->value,
                self::iso($event->bedtime),
            ),
            default => throw new LogicException('No public event for ' . $event::class),
        };
    }

    private static function iso(DateTimeImmutable $time): string
    {
        return $time->format(DateTimeInterface::ATOM);
    }
}
