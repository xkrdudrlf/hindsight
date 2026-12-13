<?php

declare(strict_types=1);

namespace App\Insights\Infrastructure\Messaging;

use App\Insights\Application\NoteAbandonedSleep;
use App\Insights\Application\NoteAbandonedSleepHandler;
use App\Sleep\PublicEvents\SleepAbandonedEvent;
use DateTimeImmutable;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

// Hears Sleep's public SleepAbandonedEvent on event.bus and translates it into
// Insights' own terms, so nothing past this class knows the Sleep event.
#[AsMessageHandler(bus: 'event.bus')]
final readonly class SleepAbandonedListener
{
    public function __construct(private NoteAbandonedSleepHandler $noteAbandonedSleep)
    {
    }

    public function __invoke(SleepAbandonedEvent $event): void
    {
        ($this->noteAbandonedSleep)(new NoteAbandonedSleep($event->sleepId, new DateTimeImmutable($event->bedtime)));
    }
}
