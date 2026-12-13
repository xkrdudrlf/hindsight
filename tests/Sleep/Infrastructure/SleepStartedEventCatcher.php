<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure;

use App\Sleep\PublicEvents\SleepStartedEvent;

// A throwaway handler on event.bus, registered only in the test environment,
// that keeps every SleepStartedEvent it receives.
final class SleepStartedEventCatcher
{
    /** @var list<SleepStartedEvent> */
    public array $caught = [];

    public function __invoke(SleepStartedEvent $event): void
    {
        $this->caught[] = $event;
    }
}
