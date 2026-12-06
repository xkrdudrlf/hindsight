<?php

declare(strict_types=1);

namespace App\Sleep\Domain;

interface SleepRepository
{
    public function nextIdentity(): SleepId;

    public function save(Sleep $sleep): void;

    public function byId(SleepId $id): ?Sleep;

    public function hasOpenSleep(): bool;
}
