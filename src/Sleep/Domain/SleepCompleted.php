<?php

declare(strict_types=1);

namespace App\Sleep\Domain;

use DateTimeImmutable;

final readonly class SleepCompleted
{
    public function __construct(
        public SleepId $sleepId,
        public DateTimeImmutable $bedtime,
        public DateTimeImmutable $wakeUp,
    ) {
    }
}
