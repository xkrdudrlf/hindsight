<?php

declare(strict_types=1);

namespace App\Tests\UI\Console;

use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepRepository;
use App\Sleep\Domain\SleepStatus;
use App\Tests\Support\DatabaseTestCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SleepCommandTest extends DatabaseTestCase
{
    // Slice 2, step 8. Starting, completing and abandoning sleeps through the real container stores them in PostgreSQL.
    public function test_start_complete_and_abandon_through_the_console_are_stored(): void
    {
        $completedId = $this->startSleep('2026-12-06 23:30+09:00');
        $this->executeSleepCommand('app:sleep:complete', ['id' => $completedId, 'wake-up' => '2026-12-07 07:00+09:00']);
        $abandonedId = $this->startSleep('2026-12-07 23:45+09:00');
        $this->executeSleepCommand('app:sleep:abandon', ['id' => $abandonedId]);

        $this->entityManagerClear();
        $sleeps = self::getContainer()->get(SleepRepository::class);
        $completed = $sleeps->byId(new SleepId($completedId));
        $abandoned = $sleeps->byId(new SleepId($abandonedId));

        self::assertSame(SleepStatus::Completed, $completed->status());
        self::assertEquals(new DateTimeImmutable('2026-12-07 07:00+09:00'), $completed->wakeUp());
        self::assertSame(SleepStatus::Abandoned, $abandoned->status());
        self::assertFalse($sleeps->hasOpenSleep());
    }

    private function startSleep(string $bedtime): string
    {
        $output = $this->executeSleepCommand('app:sleep:start', ['bedtime' => $bedtime]);
        self::assertMatchesRegularExpression('/Started sleep ([0-9a-f-]{36})/', $output);
        preg_match('/Started sleep ([0-9a-f-]{36})/', $output, $match);

        return $match[1];
    }

    /** @param array<string, string> $input */
    private function executeSleepCommand(string $name, array $input): string
    {
        $tester = new CommandTester((new Application(self::$kernel))->find($name));
        $tester->execute($input);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());

        return $tester->getDisplay();
    }

    private function entityManagerClear(): void
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();
    }
}
