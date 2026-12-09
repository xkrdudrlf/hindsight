<?php

declare(strict_types=1);

namespace App\UI\Console;

use App\Sleep\Application\StartSleep;
use App\Sleep\Application\StartSleepHandler;
use DateTimeImmutable;
use DomainException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:sleep:start', description: 'Start a sleep (log bedtime)')]
final readonly class StartSleepCommand
{
    public function __construct(private StartSleepHandler $handler)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Bedtime with its offset, for example "2026-12-08 23:30+09:00"')] string $bedtime,
    ): int {
        try {
            $id = ($this->handler)(new StartSleep(new DateTimeImmutable($bedtime)));
        } catch (DomainException $refused) {
            $io->error('Refused: ' . $refused::class);

            return Command::FAILURE;
        }

        $io->success('Started sleep ' . $id->value);

        return Command::SUCCESS;
    }
}
