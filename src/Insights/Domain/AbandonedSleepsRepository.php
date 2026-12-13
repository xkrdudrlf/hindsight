<?php

declare(strict_types=1);

namespace App\Insights\Domain;

interface AbandonedSleepsRepository
{
    public function get(): AbandonedSleeps;

    public function save(AbandonedSleeps $abandonedSleeps): void;
}
