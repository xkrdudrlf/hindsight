<?php

declare(strict_types=1);

namespace App\Sleep\Application;

use App\Sleep\Domain\SleepId;
use DateTimeImmutable;

final readonly class CompleteSleep
{
    public function __construct(
        public SleepId $sleepId,
        public DateTimeImmutable $wakeUp,
    ) {
    }
}
