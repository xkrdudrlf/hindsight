<?php

declare(strict_types=1);

namespace App\Insights\Domain;

use DateTimeImmutable;

// Insights' record of the sleeps that Sleep announced as abandoned.
// It knows only each sleep's id and bedtime, nothing else about Sleep.
final class AbandonedSleeps
{
    /** @var list<array{string, DateTimeImmutable}> */
    private array $noted = [];

    public function note(string $sleepId, DateTimeImmutable $bedtime): void
    {
        $this->noted[] = [$sleepId, $bedtime];
    }

    public function count(): int
    {
        return count($this->noted);
    }
}
