<?php

declare(strict_types=1);

namespace App\Tests\Support;

final class DatabaseTestCaseTest extends DatabaseTestCase
{
    // Slice 2, step 4. Integration tests use hindsight_test, never the dev data, and each test runs in a transaction that is rolled back.
    public function test_integration_tests_run_against_the_migrated_test_database_inside_a_transaction(): void
    {
        $connection = $this->connection();

        self::assertSame('hindsight_test', $connection->fetchOne('SELECT current_database()'));
        self::assertTrue($connection->createSchemaManager()->tablesExist(['sleep']));
        self::assertTrue($connection->isTransactionActive());
    }
}
