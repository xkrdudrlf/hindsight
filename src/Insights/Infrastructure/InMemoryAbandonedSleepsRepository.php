<?php

declare(strict_types=1);

namespace App\Insights\Infrastructure;

use App\Insights\Domain\AbandonedSleeps;
use App\Insights\Domain\AbandonedSleepsRepository;

// Insights has no persistence yet, so the record lives only as long as the process.
// Stores and hands out copies, like a database would: a change to a loaded record
// is not visible here until it is saved.
final class InMemoryAbandonedSleepsRepository implements AbandonedSleepsRepository
{
    private AbandonedSleeps $abandonedSleeps;

    public function __construct()
    {
        $this->abandonedSleeps = new AbandonedSleeps();
    }

    public function get(): AbandonedSleeps
    {
        return clone $this->abandonedSleeps;
    }

    public function save(AbandonedSleeps $abandonedSleeps): void
    {
        $this->abandonedSleeps = clone $abandonedSleeps;
    }
}
