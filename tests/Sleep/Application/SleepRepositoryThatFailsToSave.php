<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepRepository;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use RuntimeException;

// Reads from the in-memory sleeps it is given, but every save fails, like a database that is down.
final readonly class SleepRepositoryThatFailsToSave implements SleepRepository
{
    public function __construct(private InMemorySleepRepository $sleeps)
    {
    }

    public function nextIdentity(): SleepId
    {
        return $this->sleeps->nextIdentity();
    }

    public function save(Sleep $sleep): void
    {
        throw new RuntimeException('Saving failed.');
    }

    public function byId(SleepId $id): ?Sleep
    {
        return $this->sleeps->byId($id);
    }

    public function hasOpenSleep(): bool
    {
        return $this->sleeps->hasOpenSleep();
    }
}
