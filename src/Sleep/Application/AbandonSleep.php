<?php

declare(strict_types=1);

namespace App\Sleep\Application;

use App\Sleep\Domain\SleepId;

final readonly class AbandonSleep
{
    public function __construct(public SleepId $sleepId)
    {
    }
}
