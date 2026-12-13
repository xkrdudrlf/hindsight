<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Application;

use App\Sleep\Application\AbandonSleep;
use App\Sleep\Application\AbandonSleepHandler;
use App\Sleep\Application\CompleteSleep;
use App\Sleep\Application\CompleteSleepHandler;
use App\Sleep\Application\StartSleep;
use App\Sleep\Application\StartSleepHandler;
use App\Sleep\Domain\Sleep;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class FailedSavePublishesNothingTest extends TestCase
{
    // Slice 3, step 3. If saving throws, nothing is published.
    /** @param Closure(InMemorySleepRepository, FakeSleepEventPublisher): void $command */
    #[DataProvider('commands')]
    public function test_nothing_is_published_when_saving_fails(Closure $command): void
    {
        $publisher = new FakeSleepEventPublisher();

        try {
            $command(new InMemorySleepRepository(), $publisher);
            self::fail('Saving did not fail.');
        } catch (RuntimeException $e) {
            self::assertSame('Saving failed.', $e->getMessage());
        }

        self::assertSame([], $publisher->published);
    }

    /** @return iterable<string, array{Closure(InMemorySleepRepository, FakeSleepEventPublisher): void}> */
    public static function commands(): iterable
    {
        yield 'start' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher): void {
                (new StartSleepHandler(new SleepRepositoryThatFailsToSave($sleeps), $publisher))(
                    new StartSleep(new DateTimeImmutable('2026-12-06 23:30')),
                );
            },
        ];
        yield 'complete' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher): void {
                $id = $sleeps->nextIdentity();
                $sleeps->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30')));
                (new CompleteSleepHandler(new SleepRepositoryThatFailsToSave($sleeps), $publisher))(
                    new CompleteSleep($id, new DateTimeImmutable('2026-12-07 07:00')),
                );
            },
        ];
        yield 'abandon' => [
            static function (InMemorySleepRepository $sleeps, FakeSleepEventPublisher $publisher): void {
                $id = $sleeps->nextIdentity();
                $sleeps->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30')));
                (new AbandonSleepHandler(new SleepRepositoryThatFailsToSave($sleeps), $publisher))(new AbandonSleep($id));
            },
        ];
    }
}
