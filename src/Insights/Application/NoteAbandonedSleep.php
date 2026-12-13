<?php

declare(strict_types=1);

namespace App\Insights\Application;

use DateTimeImmutable;

final readonly class NoteAbandonedSleep
{
    public function __construct(
        public string $sleepId,
        public DateTimeImmutable $bedtime,
    ) {
    }
}
