<?php

declare(strict_types=1);

namespace App\Sleep\Application;

use App\Sleep\Domain\SleepRepository;

final readonly class AbandonSleepHandler
{
    public function __construct(private SleepRepository $sleeps)
    {
    }

    public function __invoke(AbandonSleep $command): void
    {
        $sleep = $this->sleeps->byId($command->sleepId);

        if ($sleep === null) {
            throw new SleepNotFound();
        }

        $sleep->abandon();
        $this->sleeps->save($sleep);
    }
}
