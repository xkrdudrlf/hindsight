<?php

declare(strict_types=1);

namespace App\UI\Console;

use App\Sleep\Application\AbandonSleep;
use App\Sleep\Application\AbandonSleepHandler;
use App\Sleep\Domain\SleepId;
use DomainException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:sleep:abandon', description: 'Abandon a sleep ("I don\'t remember" the wake-up)')]
final readonly class AbandonSleepCommand
{
    public function __construct(private AbandonSleepHandler $handler)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Sleep id')] string $id,
    ): int {
        try {
            ($this->handler)(new AbandonSleep(new SleepId($id)));
        } catch (DomainException $refused) {
            $io->error('Refused: ' . $refused::class);

            return Command::FAILURE;
        }

        $io->success('Abandoned sleep ' . $id);

        return Command::SUCCESS;
    }
}
