<?php

declare(strict_types=1);

namespace App\Sleep\Application;

use App\Sleep\Domain\Sleep;
use App\Sleep\Domain\SleepId;
use App\Sleep\Domain\SleepRepository;

final readonly class StartSleepHandler
{
    public function __construct(private SleepRepository $sleeps)
    {
    }

    public function __invoke(StartSleep $command): SleepId
    {
        if ($this->sleeps->hasOpenSleep()) {
            throw new AnotherSleepIsOpen();
        }

        $sleep = Sleep::start($this->sleeps->nextIdentity(), $command->bedtime);
        $this->sleeps->save($sleep);

        return $sleep->id();
    }
}
