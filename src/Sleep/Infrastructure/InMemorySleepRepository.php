<?php

declare(strict_types=1);

namespace App\Sleep\Infrastructure;

use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepRepository;
use App\Sleep\Domain\SleepStatus;

final class InMemorySleepRepository implements SleepRepository
{
    /** @var array<string, Sleep> */
    private array $sleeps = [];

    private int $lastNumber = 0;

    public function nextIdentity(): SleepId
    {
        return new SleepId('sleep-' . ++$this->lastNumber);
    }

    // Stores and hands out copies, like a database would: a change to a loaded
    // sleep is not visible here until it is saved.
    public function save(Sleep $sleep): void
    {
        $this->sleeps[$sleep->id()->value] = clone $sleep;
    }

    public function byId(SleepId $id): ?Sleep
    {
        $sleep = $this->sleeps[$id->value] ?? null;

        return $sleep === null ? null : clone $sleep;
    }

    public function hasOpenSleep(): bool
    {
        foreach ($this->sleeps as $sleep) {
            if ($sleep->status() === SleepStatus::Open) {
                return true;
            }
        }

        return false;
    }
}
