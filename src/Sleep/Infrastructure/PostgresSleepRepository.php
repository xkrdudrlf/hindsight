<?php

declare(strict_types=1);

namespace App\Sleep\Infrastructure;

use App\Sleep\Application\AnotherSleepIsOpen;
use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepRepository;
use App\Sleep\Domain\SleepStatus;
use App\Sleep\Infrastructure\Persistence\SleepMapper;
use App\Sleep\Infrastructure\Persistence\SleepRecord;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class PostgresSleepRepository implements SleepRepository
{
    private readonly SleepMapper $mapper;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        $this->mapper = new SleepMapper();
    }

    public function nextIdentity(): SleepId
    {
        return new SleepId(Uuid::v7()->toRfc4122());
    }

    public function save(Sleep $sleep): void
    {
        $record = $this->entityManager->find(SleepRecord::class, $sleep->id()->value);

        if ($record === null) {
            $this->entityManager->persist($this->mapper->toRecord($sleep));
        } else {
            $this->mapper->updateRecord($record, $sleep);
        }

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $e) {
            // Rule 1 backed by the database: the StartSleep handler checks first, but two
            // simultaneous requests can both pass that check. The index stops the second.
            if (str_contains($e->getMessage(), SleepRecord::ONE_OPEN_SLEEP_INDEX)) {
                throw new AnotherSleepIsOpen(previous: $e);
            }

            throw $e;
        }
    }

    public function byId(SleepId $id): ?Sleep
    {
        // The id column is a uuid, and PostgreSQL rejects anything else with an error.
        // An id that cannot be a uuid cannot be stored here, so it is simply not found.
        if (!Uuid::isValid($id->value)) {
            return null;
        }

        $record = $this->entityManager->find(SleepRecord::class, $id->value);

        return $record === null ? null : $this->mapper->toSleep($record);
    }

    public function hasOpenSleep(): bool
    {
        return $this->entityManager->getRepository(SleepRecord::class)
            ->count(['status' => SleepMapper::statusToColumn(SleepStatus::Open)]) > 0;
    }
}
