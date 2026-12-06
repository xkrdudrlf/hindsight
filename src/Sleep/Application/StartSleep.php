<?php

declare(strict_types=1);

namespace App\Sleep\Application;

use DateTimeImmutable;

final readonly class StartSleep
{
    public function __construct(public DateTimeImmutable $bedtime)
    {
    }
}
