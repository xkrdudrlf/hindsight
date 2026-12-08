<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure;

use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepRepository;
use App\Sleep\Domain\SleepStatus;
use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

// The behaviour every SleepRepository must have, written once and run against each
// implementation. A trait rather than an abstract class, because the PostgreSQL test
// needs DatabaseTestCase as its parent and the in-memory test a plain TestCase.
trait SleepRepositoryContract
{
    abstract protected function repository(): SleepRepository;

    // Makes the next load come from storage rather than from anything the
    // implementation still holds in memory (Doctrine's identity map, for example).
    abstract protected function forgetLoadedState(): void;

    // Slice 2, step 5. nextIdentity() gives a different id each time.
    public function test_next_identity_gives_a_different_id_each_time(): void
    {
        $repository = $this->repository();

        self::assertNotEquals($repository->nextIdentity(), $repository->nextIdentity());
    }

    // Slice 2, step 5. A saved sleep comes back with the same id, bedtime, wake-up and status.
    public function test_a_saved_sleep_comes_back_with_the_same_id_bedtime_wake_up_and_status(): void
    {
        $repository = $this->repository();
        $id = $repository->nextIdentity();
        $sleep = Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30:00+09:00'));
        $sleep->complete(new DateTimeImmutable('2026-12-07 07:00:00+09:00'));

        $repository->save($sleep);
        $this->forgetLoadedState();
        $loaded = $repository->byId($id);

        self::assertNotNull($loaded);
        self::assertEquals($id, $loaded->id());
        self::assertEquals(new DateTimeImmutable('2026-12-06 23:30:00+09:00'), $loaded->bedtime());
        self::assertEquals(new DateTimeImmutable('2026-12-07 07:00:00+09:00'), $loaded->wakeUp());
        self::assertSame(SleepStatus::Completed, $loaded->status());
    }

    // Slice 2, step 5. byId for an unknown id gives null, whether or not the id looks like one this repository hands out.
    #[DataProvider('unknownIds')]
    public function test_by_id_for_an_unknown_id_gives_null(string $unknownId): void
    {
        self::assertNull($this->repository()->byId(new SleepId($unknownId)));
    }

    /** @return iterable<string, array{string}> */
    public static function unknownIds(): iterable
    {
        yield 'well-formed uuid' => ['0193a8c0-0000-7000-8000-000000000000'];
        yield 'malformed id' => ['no-such-sleep'];
    }

    // Slice 2, step 5. Saving a loaded sleep again after a change updates it, without adding a second one.
    #[DataProvider('changesToASavedSleep')]
    public function test_saving_a_sleep_again_after_a_change_updates_it(
        Closure $change,
        SleepStatus $expectedStatus,
        ?DateTimeImmutable $expectedWakeUp,
    ): void {
        $repository = $this->repository();
        $id = $repository->nextIdentity();
        $repository->save(Sleep::start($id, new DateTimeImmutable('2026-12-06 23:30:00+09:00')));
        $this->forgetLoadedState();

        $sleep = $repository->byId($id);
        $change($sleep);
        $repository->save($sleep);
        $this->forgetLoadedState();
        $loaded = $repository->byId($id);

        self::assertSame($expectedStatus, $loaded->status());
        self::assertEquals($expectedWakeUp, $loaded->wakeUp());
        self::assertEquals(new DateTimeImmutable('2026-12-06 23:30:00+09:00'), $loaded->bedtime());
    }

    /** @return iterable<string, array{Closure(Sleep): void, SleepStatus, ?DateTimeImmutable}> */
    public static function changesToASavedSleep(): iterable
    {
        yield 'completed' => [
            static fn (Sleep $sleep) => $sleep->complete(new DateTimeImmutable('2026-12-07 07:00:00+09:00')),
            SleepStatus::Completed,
            new DateTimeImmutable('2026-12-07 07:00:00+09:00'),
        ];
        yield 'abandoned' => [
            static fn (Sleep $sleep) => $sleep->abandon(),
            SleepStatus::Abandoned,
            null,
        ];
    }

    // Slice 2, step 5. hasOpenSleep() is true only while a sleep is open: false with no sleeps, or when all are completed or abandoned.
    /** @param list<SleepStatus> $statuses */
    #[DataProvider('storedSleepsAndWhetherOneIsOpen')]
    public function test_has_open_sleep_is_true_only_while_a_sleep_is_open(array $statuses, bool $expected): void
    {
        $repository = $this->repository();
        $bedtime = new DateTimeImmutable('2026-12-01 23:30:00+09:00');

        foreach ($statuses as $status) {
            $sleep = Sleep::start($repository->nextIdentity(), $bedtime);
            match ($status) {
                SleepStatus::Open => null,
                SleepStatus::Completed => $sleep->complete($bedtime->modify('+7 hours')),
                SleepStatus::Abandoned => $sleep->abandon(),
            };
            $repository->save($sleep);
            $bedtime = $bedtime->modify('+1 day');
        }
        $this->forgetLoadedState();

        self::assertSame($expected, $repository->hasOpenSleep());
    }

    /** @return iterable<string, array{list<SleepStatus>, bool}> */
    public static function storedSleepsAndWhetherOneIsOpen(): iterable
    {
        yield 'no sleeps' => [[], false];
        yield 'one open sleep' => [[SleepStatus::Open], true];
        yield 'only completed and abandoned sleeps' => [[SleepStatus::Completed, SleepStatus::Abandoned], false];
        yield 'an open sleep after completed and abandoned ones' => [[SleepStatus::Completed, SleepStatus::Abandoned, SleepStatus::Open], true];
    }
}
