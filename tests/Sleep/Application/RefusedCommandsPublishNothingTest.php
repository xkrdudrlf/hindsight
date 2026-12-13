<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Application\AbandonSleep;
use App\Sleep\Application\AbandonSleepHandler;
use App\Sleep\Application\AnotherSleepIsOpen;
use App\Sleep\Application\CompleteSleep;
use App\Sleep\Application\CompleteSleepHandler;
use App\Sleep\Application\SleepNotFound;
use App\Sleep\Application\StartSleep;
use App\Sleep\Application\StartSleepHandler;
use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepAlreadyCompleted;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepNotOpen;
use App\Sleep\Domain\WakeUpNotAfterBedtime;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RefusedCommandsPublishNothingTest extends TestCase
{
    // Slice 3, step 3. A refused command publishes nothing.
    /**
     * @param Closure(InMemorySleepRepository, FakeSleepEventPublisher): void $refusedCommand
     * @param class-string<\Throwable> $refusal
     */
    #[DataProvider('refusedCommands')]
    public function test_a_refused_command_publishes_nothing(Closure $refusedCommand, string $refusal): void
    {
        $publisher = new FakeSleepEventPublisher();

        try {
            $refusedCommand(new InMemorySleepRepository(), $publisher);
            self::fail('The command was not refused.');
        } catch (\Throwable $e) {
            self::assertInstanceOf($refusal, $e);
        }

        self::assertSame([], $publisher->published);
    }

    /** @return iterable<string, array{Closure(InMemorySleepRepository, FakeSleepEventPublisher): void, class-string<\Throwable>}> */
    public static function refusedCommands(): iterable
    {
        $bedtime = new DateTimeImmutable('2026-12-06 23:30');
        $wakeUp = new DateTimeImmutable('2026-12-07 07:00');

        yield 'start while another sleep is open' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher) use ($bedtime): void {
                $sleeps->save(Sleep::start($sleeps->nextIdentity(), $bedtime));
                (new StartSleepHandler($sleeps, $publisher))(new StartSleep(new DateTimeImmutable('2026-12-07 23:00')));
            },
            AnotherSleepIsOpen::class,
        ];
        yield 'complete with a wake-up not after bedtime' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher) use ($bedtime): void {
                $id = $sleeps->nextIdentity();
                $sleeps->save(Sleep::start($id, $bedtime));
                (new CompleteSleepHandler($sleeps, $publisher))(new CompleteSleep($id, $bedtime));
            },
            WakeUpNotAfterBedtime::class,
        ];
        yield 'complete an unknown sleep' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher) use ($wakeUp): void {
                (new CompleteSleepHandler($sleeps, $publisher))(new CompleteSleep(new SleepId('no-such-sleep'), $wakeUp));
            },
            SleepNotFound::class,
        ];
        yield 'abandon an unknown sleep' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher): void {
                (new AbandonSleepHandler($sleeps, $publisher))(new AbandonSleep(new SleepId('no-such-sleep')));
            },
            SleepNotFound::class,
        ];
        yield 'complete an already completed sleep' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher) use ($bedtime, $wakeUp): void {
                $id = $sleeps->nextIdentity();
                $sleep = Sleep::start($id, $bedtime);
                $sleep->complete($wakeUp);
                $sleeps->save($sleep);
                (new CompleteSleepHandler($sleeps, $publisher))(new CompleteSleep($id, $wakeUp));
            },
            SleepAlreadyCompleted::class,
        ];
        yield 'abandon a completed sleep' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher) use ($bedtime, $wakeUp): void {
                $id = $sleeps->nextIdentity();
                $sleep = Sleep::start($id, $bedtime);
                $sleep->complete($wakeUp);
                $sleeps->save($sleep);
                (new AbandonSleepHandler($sleeps, $publisher))(new AbandonSleep($id));
            },
            SleepNotOpen::class,
        ];
        yield 'abandon an already abandoned sleep' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher) use ($bedtime): void {
                $id = $sleeps->nextIdentity();
                $sleep = Sleep::start($id, $bedtime);
                $sleep->abandon();
                $sleeps->save($sleep);
                (new AbandonSleepHandler($sleeps, $publisher))(new AbandonSleep($id));
            },
            SleepNotOpen::class,
        ];
    }
}
