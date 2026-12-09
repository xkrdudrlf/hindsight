<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure;

use App\Sleep\Application\AbandonSleepHandler;
use App\Sleep\Application\CompleteSleepHandler;
use App\Sleep\Application\StartSleepHandler;
use App\Sleep\Domain\SleepRepository;
use App\Sleep\Infrastructure\InMemorySleepRepository;
use App\Sleep\Infrastructure\PostgresSleepRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SleepServicesTest extends KernelTestCase
{
    // Slice 2, step 7. The app's SleepRepository is the PostgreSQL one; the in-memory one is for tests only.
    public function test_the_sleep_repository_service_is_the_postgres_one(): void
    {
        $container = self::getContainer();

        self::assertInstanceOf(PostgresSleepRepository::class, $container->get(SleepRepository::class));
        self::assertFalse($container->has(InMemorySleepRepository::class));
    }

    // Slice 2, step 7. The three command handlers are registered as services.
    /** @param class-string $handler */
    #[DataProvider('handlers')]
    public function test_each_command_handler_is_a_service(string $handler): void
    {
        self::assertInstanceOf($handler, self::getContainer()->get($handler));
    }

    /** @return iterable<string, array{class-string}> */
    public static function handlers(): iterable
    {
        yield 'StartSleep' => [StartSleepHandler::class];
        yield 'CompleteSleep' => [CompleteSleepHandler::class];
        yield 'AbandonSleep' => [AbandonSleepHandler::class];
    }
}
