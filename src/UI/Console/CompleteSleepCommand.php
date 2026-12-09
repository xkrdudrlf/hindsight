<?php

declare(strict_types=1);

namespace App\UI\Console;

use App\Sleep\Application\CompleteSleep;
use App\Sleep\Application\CompleteSleepHandler;
use App\Sleep\Domain\SleepId;
use DateTimeImmutable;
use DomainException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:sleep:complete', description: 'Complete a sleep (log wake-up)')]
final readonly class CompleteSleepCommand
{
    public function __construct(private CompleteSleepHandler $handler)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Sleep id')] string $id,
        #[Argument('Wake-up with its offset, for example "2026-12-09 07:00+09:00"')] string $wakeUp,
    ): int {
        try {
            ($this->handler)(new CompleteSleep(new SleepId($id), new DateTimeImmutable($wakeUp)));
        } catch (DomainException $refused) {
            $io->error('Refused: ' . $refused::class);

            return Command::FAILURE;
        }

        $io->success('Completed sleep ' . $id);

        return Command::SUCCESS;
    }
}
