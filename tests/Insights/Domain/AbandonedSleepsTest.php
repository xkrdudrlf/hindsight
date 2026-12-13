<?php

declare(strict_types=1);

namespace App\Tests\Insights\Domain;

use App\Insights\Domain\AbandonedSleeps;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AbandonedSleepsTest extends TestCase
{
    // Test 1. Rule 1: noting an abandoned sleep increases the count by one.
    public function test_noting_an_abandoned_sleep_gives_a_count_of_one(): void
    {
        $abandonedSleeps = new AbandonedSleeps();

        $abandonedSleeps->note('0193a8c0-0000-7000-8000-000000000001', new DateTimeImmutable('2026-12-06 23:30'));

        self::assertSame(1, $abandonedSleeps->count());
    }
}
