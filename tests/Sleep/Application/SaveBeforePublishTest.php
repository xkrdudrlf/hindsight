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

final class SaveBeforePublishTest extends TestCase
{
    // Slice 3, step 3. The sleep is saved before the events are published.
    /** @param Closure(InMemorySleepRepository, SaveAndPublishRecorder): void $command */
    #[DataProvider('commands')]
    public function test_the_sleep_is_saved_before_the_events_are_published(Closure $command): void
    {
        $sleeps = new InMemorySleepRepository();
        $recorder = new SaveAndPublishRecorder($sleeps);

        $command($sleeps, $recorder);

        self::assertSame(['save', 'publish'], $recorder->calls);
    }

    /** @return iterable<string, array{Closure(InMemorySleepRepository, SaveAndPublishRecorder): void}> */
    public static function commands(): iterable
    {
        yield 'start' => [
            static function (InMemorySleepRepository $sleeps, SaveAndPublishRecorder $recorder): void {
                (new StartSleepHandler($recorder, $recorder))(new StartSleep(new DateTimeImmutable('2026-12-06 23:30')));
            },
        ];
        yield 'complete' => [
            static function (InMemorySleepRepository $sleeps, SaveAndPublishRecorder $recorder): void {
                $id = $sleeps->nextIdentity();
                $sleeps->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30')));
                (new CompleteSleepHandler($recorder, $recorder))(
                    new CompleteSleep($id, new DateTimeImmutable('2026-12-07 07:00')),
                );
            },
        ];
        yield 'abandon' => [
            static function (InMemorySleepRepository $sleeps, SaveAndPublishRecorder $recorder): void {
                $id = $sleeps->nextIdentity();
                $sleeps->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30')));
                (new AbandonSleepHandler($recorder, $recorder))(new AbandonSleep($id));
            },
        ];
    }
}
