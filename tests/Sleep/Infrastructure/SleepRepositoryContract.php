<?php

declare(strict_types=1);

namespace App\Tests\Sleep\Infrastructure;

use App\Sleep\Domain\SleepRepository;

// The behaviour every SleepRepository must have, written once and run against each
// implementation. A trait rather than an abstract class, because the PostgreSQL test
// needs DatabaseTestCase as its parent and the in-memory test a plain TestCase.
trait SleepRepositoryContract
{
    abstract protected function repository(): SleepRepository;

    // Slice 2, step 5. nextIdentity() gives a different id each time.
    public function test_next_identity_gives_a_different_id_each_time(): void
    {
        $repository = $this->repository();

        self::assertNotEquals($repository->nextIdentity(), $repository->nextIdentity());
    }
}
