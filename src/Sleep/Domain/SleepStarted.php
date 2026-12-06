<?php

declare(strict_types=1);

namespace App\Sleep\Domain;

use DateTimeImmutable;

final readonly class SleepStarted
{
    public function __construct(
        public SleepId $sleepId,
        public DateTimeImmutable $bedtime,
    ) {
    }
}
