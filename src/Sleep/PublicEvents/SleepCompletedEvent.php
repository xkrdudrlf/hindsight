<?php

declare(strict_types=1);

namespace App\Sleep\PublicEvents;

// Part of Sleep's published language: plain data other contexts may import.
// Times are ISO 8601 strings (DateTimeInterface::ATOM).
final readonly class SleepCompletedEvent
{
    public function __construct(
        public string $sleepId,
        public string $bedtime,
        public string $wakeUp,
    ) {
    }
}
