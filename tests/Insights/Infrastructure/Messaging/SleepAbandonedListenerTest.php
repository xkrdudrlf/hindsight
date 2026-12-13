<?php

declare(strict_types=1);

namespace App\Tests\Insights\Infrastructure\Messaging;

use App\Insights\Application\NoteAbandonedSleepHandler;
use App\Insights\Infrastructure\InMemoryAbandonedSleepsRepository;
use App\Insights\Infrastructure\Messaging\SleepAbandonedListener;
use App\Sleep\PublicEvents\SleepAbandonedEvent;
use PHPUnit\Framework\TestCase;

final class SleepAbandonedListenerTest extends TestCase
{
    // Test 4. The listener, given a SleepAbandonedEvent, makes the use case note that sleep.
    public function test_the_listener_notes_the_abandoned_sleep_from_the_event(): void
    {
        $repository = new InMemoryAbandonedSleepsRepository();
        $listener = new SleepAbandonedListener(new NoteAbandonedSleepHandler($repository));

        $listener(new SleepAbandonedEvent('0193a8c0-0000-7000-8000-000000000001', '2026-12-06T23:30:00+09:00'));

        self::assertSame(1, $repository->get()->count());
    }
}
