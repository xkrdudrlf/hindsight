<?php

declare(strict_types=1);

namespace App\Insights\Application;

use App\Insights\Domain\AbandonedSleepsRepository;

final readonly class NoteAbandonedSleepHandler
{
    public function __construct(private AbandonedSleepsRepository $abandonedSleeps)
    {
    }

    public function __invoke(NoteAbandonedSleep $command): void
    {
        $abandonedSleeps = $this->abandonedSleeps->get();
        $abandonedSleeps->note($command->sleepId, $command->bedtime);
        $this->abandonedSleeps->save($abandonedSleeps);
    }
}
