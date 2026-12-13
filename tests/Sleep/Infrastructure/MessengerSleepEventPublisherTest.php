<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure;

use App\Sleep\Application\SleepEventPublisher;
use App\Sleep\PublicEvents\SleepStartedEvent;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class MessengerSleepEventPublisherTest extends KernelTestCase
{
    // Slice 3, step 4. An event published through the real SleepEventPublisher reaches a handler on event.bus.
    public function test_a_published_event_reaches_a_handler_on_the_event_bus(): void
    {
        $container = self::getContainer();
        $event = new SleepStartedEvent('0193a8c0-0000-7000-8000-000000000001', '2026-12-06T23:30:00+09:00');

        $container->get(SleepEventPublisher::class)->publish($event);

        self::assertEquals([$event], $container->get(SleepStartedEventCatcher::class)->caught);
    }
}
