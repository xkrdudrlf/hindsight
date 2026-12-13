<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Application\SleepEventPublisher;
use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepRepository;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use App\Sleep\PublicEvents\SleepAbandonedEvent;
use App\Sleep\PublicEvents\SleepCompletedEvent;
use App\Sleep\PublicEvents\SleepStartedEvent;

// Plays both the repository and the publisher, and writes every save and publish
// into one list, so a test can see which happened first.
final class SaveAndPublishRecorder implements SleepRepository, SleepEventPublisher
{
    /** @var list<string> */
    public array $calls = [];

    public function __construct(private readonly InMemorySleepRepository $sleeps)
    {
    }

    public function nextIdentity(): SleepId
    {
        return $this->sleeps->nextIdentity();
    }

    public function save(Sleep $sleep): void
    {
        $this->calls[] = 'save';
        $this->sleeps->save($sleep);
    }

    public function byId(SleepId $id): ?Sleep
    {
        return $this->sleeps->byId($id);
    }

    public function hasOpenSleep(): bool
    {
        return $this->sleeps->hasOpenSleep();
    }

    public function publish(SleepStartedEvent|SleepCompletedEvent|SleepAbandonedEvent ...$events): void
    {
        $this->calls[] = 'publish';
    }
}
