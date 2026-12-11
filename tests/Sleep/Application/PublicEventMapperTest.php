<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Application\PublicEventMapper;
use App\Sleep\Domain\SleepAbandoned;
use App\Sleep\Domain\SleepCompleted;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepStarted;
use App\Sleep\PublicEvents\SleepAbandonedEvent;
use App\Sleep\PublicEvents\SleepCompletedEvent;
use App\Sleep\PublicEvents\SleepStartedEvent;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PublicEventMapperTest extends TestCase
{
    // Slice 3, step 2. Each domain event becomes its matching public event: the sleep id as a string, times as ISO 8601 (ATOM).
    #[DataProvider('domainEventsAndTheirPublicEvents')]
    public function test_each_domain_event_becomes_its_matching_public_event(object $domainEvent, object $expected): void
    {
        self::assertEquals($expected, (new PublicEventMapper())->toPublic($domainEvent));
    }

    /** @return iterable<string, array{object, object}> */
    public static function domainEventsAndTheirPublicEvents(): iterable
    {
        $id = new SleepId('0193a8c0-0000-7000-8000-000000000001');
        $bedtime = new DateTimeImmutable('2026-12-06 23:30:00+09:00');
        $wakeUp = new DateTimeImmutable('2026-12-07 07:00:00+09:00');

        yield 'started' => [
            new SleepStarted($id, $bedtime),
            new SleepStartedEvent('0193a8c0-0000-7000-8000-000000000001', '2026-12-06T23:30:00+09:00'),
        ];
        yield 'completed' => [
            new SleepCompleted($id, $bedtime, $wakeUp),
            new SleepCompletedEvent('0193a8c0-0000-7000-8000-000000000001', '2026-12-06T23:30:00+09:00', '2026-12-07T07:00:00+09:00'),
        ];
        yield 'abandoned' => [
            new SleepAbandoned($id, $bedtime),
            new SleepAbandonedEvent('0193a8c0-0000-7000-8000-000000000001', '2026-12-06T23:30:00+09:00'),
        ];
    }
}
