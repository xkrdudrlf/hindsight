<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

// Base for tests that touch PostgreSQL. They run against hindsight_test (the test
// environment adds the _test suffix), and every test runs inside a transaction that
// is rolled back afterwards, so tests never see each other's rows.
abstract class DatabaseTestCase extends KernelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $this->connection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $connection = $this->connection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    protected function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
