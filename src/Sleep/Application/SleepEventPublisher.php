<?php

declare(strict_types=1);

namespace App\Sleep\Application;

use App\Sleep\PublicEvents\SleepAbandonedEvent;
use App\Sleep\PublicEvents\SleepCompletedEvent;
use App\Sleep\PublicEvents\SleepStartedEvent;

// The port through which Sleep tells other contexts what happened.
// Handlers call it only after the sleep has been saved.
interface SleepEventPublisher
{
    public function publish(SleepStartedEvent|SleepCompletedEvent|SleepAbandonedEvent ...$events): void;
}
