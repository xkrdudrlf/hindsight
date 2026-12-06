<?php

declare(strict_types=1);

namespace App\Sleep\Application;

use App\Sleep\Domain\SleepRepository;

final readonly class CompleteSleepHandler
{
    public function __construct(private SleepRepository $sleeps)
    {
    }

    public function __invoke(CompleteSleep $command): void
    {
        $sleep = $this->sleeps->byId($command->sleepId);

        if ($sleep === null) {
            throw new SleepNotFound();
        }

        $sleep->complete($command->wakeUp);
        $this->sleeps->save($sleep);
    }
}
