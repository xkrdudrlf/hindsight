<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Application\SleepEventPublisher;
use App\Sleep\PublicEvents\SleepAbandonedEvent;
use App\Sleep\PublicEvents\SleepCompletedEvent;
use App\Sleep\PublicEvents\SleepStartedEvent;

// Remembers every public event it was given, in order.
final class FakeSleepEventPublisher implements SleepEventPublisher
{
    /** @var list<SleepStartedEvent|SleepCompletedEvent|SleepAbandonedEvent> */
    public array $published = [];

    public function publish(SleepStartedEvent|SleepCompletedEvent|SleepAbandonedEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->published[] = $event;
        }
    }
}
