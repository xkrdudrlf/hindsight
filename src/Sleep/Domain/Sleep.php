<?php

declare(strict_types=1);

namespace App\Sleep\Domain;

use DateTimeImmutable;

final class Sleep
{
    /** @var list<object> */
    private array $recordedEvents = [];

    private function __construct(
        private readonly SleepId $id,
        private readonly DateTimeImmutable $bedtime,
        private SleepStatus $status,
        private ?DateTimeImmutable $wakeUp,
    ) {
    }

    public static function start(SleepId $id, DateTimeImmutable $bedtime): self
    {
        $sleep = new self($id, $bedtime, SleepStatus::Open, null);
        $sleep->recordedEvents[] = new SleepStarted($id, $bedtime);

        return $sleep;
    }

    public function complete(DateTimeImmutable $wakeUp): void
    {
        if ($this->status === SleepStatus::Completed) {
            throw new SleepAlreadyCompleted();
        }

        if ($wakeUp <= $this->bedtime) {
            throw new WakeUpNotAfterBedtime();
        }

        $this->wakeUp = $wakeUp;
        $this->status = SleepStatus::Completed;
        $this->recordedEvents[] = new SleepCompleted($this->id, $this->bedtime, $wakeUp);
    }

    public function abandon(): void
    {
        if ($this->status !== SleepStatus::Open) {
            throw new SleepNotOpen();
        }

        $this->status = SleepStatus::Abandoned;
        $this->recordedEvents[] = new SleepAbandoned($this->id, $this->bedtime);
    }

    /** @return list<object> */
    public function recordedEvents(): array
    {
        return $this->recordedEvents;
    }

    public function durationInMinutes(): ?int
    {
        if ($this->wakeUp === null) {
            return null;
        }

        return intdiv($this->wakeUp->getTimestamp() - $this->bedtime->getTimestamp(), 60);
    }

    public function id(): SleepId
    {
        return $this->id;
    }

    public function bedtime(): DateTimeImmutable
    {
        return $this->bedtime;
    }

    public function status(): SleepStatus
    {
        return $this->status;
    }

    public function wakeUp(): ?DateTimeImmutable
    {
        return $this->wakeUp;
    }
}
