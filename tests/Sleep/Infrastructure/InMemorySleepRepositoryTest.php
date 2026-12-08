<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure;

use App\Sleep\Domain\SleepRepository;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use PHPUnit\Framework\TestCase;

final class InMemorySleepRepositoryTest extends TestCase
{
    use SleepRepositoryContract;

    protected function repository(): SleepRepository
    {
        return new InMemorySleepRepository();
    }

    protected function forgetLoadedState(): void
    {
        // Nothing to forget: it already hands out copies.
    }
}
