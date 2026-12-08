<?php

declare(strict_types=1);

namespace App\Sleep\Infrastructure;

use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepRepository;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Component\Uid\Uuid;

final class PostgresSleepRepository implements SleepRepository
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): SleepId
    {
        return new SleepId(Uuid::v7()->toRfc4122());
    }

    public function save(Sleep $sleep): void
    {
        throw new LogicException('Not built yet.');
    }

    public function byId(SleepId $id): ?Sleep
    {
        throw new LogicException('Not built yet.');
    }

    public function hasOpenSleep(): bool
    {
        throw new LogicException('Not built yet.');
    }
}
