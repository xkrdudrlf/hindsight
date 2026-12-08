<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure;

use App\Sleep\Application\AnotherSleepIsOpen;
use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepRepository;
use App\Sleep\Infrastructure\PostgresSleepRepository;
use App\Tests\Support\DatabaseTestCase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class PostgresSleepRepositoryTest extends DatabaseTestCase
{
    use SleepRepositoryContract;

    protected function repository(): SleepRepository
    {
        return new PostgresSleepRepository($this->entityManager());
    }

    protected function forgetLoadedState(): void
    {
        $this->entityManager()->clear();
    }

    // Slice 2, step 6. Ids are UUID v7 (time-ordered), as decided for slice 2.
    public function test_next_identity_gives_a_uuid_v7(): void
    {
        $id = $this->repository()->nextIdentity();

        self::assertInstanceOf(UuidV7::class, Uuid::fromString($id->value));
    }

    // Slice 2, step 5. Rule 1 backed by the database: a second open sleep is refused with the same refusal the StartSleep handler gives.
    public function test_saving_a_second_open_sleep_is_refused_as_another_sleep_is_open(): void
    {
        $repository = $this->repository();
        $repository->save(Sleep::start($repository->nextIdentity(), new DateTimeImmutable('2026-12-06 23:30:00+09:00')));

        $this->expectException(AnotherSleepIsOpen::class);

        $repository->save(Sleep::start($repository->nextIdentity(), new DateTimeImmutable('2026-12-07 23:30:00+09:00')));
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
