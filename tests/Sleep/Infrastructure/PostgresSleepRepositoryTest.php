<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure;

use App\Sleep\Domain\SleepRepository;
use App\Sleep\Infrastructure\PostgresSleepRepository;
use App\Tests\Support\DatabaseTestCase;
use Doctrine\ORM\EntityManagerInterface;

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

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
