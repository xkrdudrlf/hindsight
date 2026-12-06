<?php

declare(strict_types=1);

namespace App\Sleep\Domain;

final readonly class SleepId
{
    public function __construct(public string $value)
    {
    }
}
