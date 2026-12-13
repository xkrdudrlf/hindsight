<?php

declare(strict_types=1);

namespace App\Sleep\Infrastructure;

use App\Sleep\Application\SleepEventPublisher;
use App\Sleep\PublicEvents\SleepAbandonedEvent;
use App\Sleep\PublicEvents\SleepCompletedEvent;
use App\Sleep\PublicEvents\SleepStartedEvent;
use Symfony\Component\Messenger\MessageBusInterface;

// Sends Sleep's public events onto Symfony Messenger's event.bus, the app's
// only and default bus, so MessageBusInterface autowires to it.
final readonly class MessengerSleepEventPublisher implements SleepEventPublisher
{
    public function __construct(private MessageBusInterface $eventBus)
    {
    }

    public function publish(SleepStartedEvent|SleepCompletedEvent|SleepAbandonedEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->eventBus->dispatch($event);
        }
    }
}
