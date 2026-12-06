<?php

declare(strict_types=1);

namespace App\Sleep\Domain;

enum SleepStatus
{
    case Open;
    case Completed;
    case Abandoned;
}
