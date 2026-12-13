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

    // Test 2. Rule 1: each abandoned sleep noted adds one to the count.
    public function test_noting_two_different_abandoned_sleeps_gives_a_count_of_two(): void
    {
        $abandonedSleeps = new AbandonedSleeps();

        $abandonedSleeps->note('0193a8c0-0000-7000-8000-000000000001', new DateTimeImmutable('2026-12-06 23:30'));
        $abandonedSleeps->note('0193a8c0-0000-7000-8000-000000000002', new DateTimeImmutable('2026-12-07 23:00'));

        self::assertSame(2, $abandonedSleeps->count());
    }

    // Test 3. Rule 2: noting the same sleep id twice counts it once.
    public function test_noting_the_same_sleep_id_twice_gives_a_count_of_one(): void
    {
        $abandonedSleeps = new AbandonedSleeps();

        $abandonedSleeps->note('0193a8c0-0000-7000-8000-000000000001', new DateTimeImmutable('2026-12-06 23:30'));
        $abandonedSleeps->note('0193a8c0-0000-7000-8000-000000000001', new DateTimeImmutable('2026-12-06 23:30'));

        self::assertSame(1, $abandonedSleeps->count());
    }
}
