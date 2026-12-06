<?php

declare(strict_types=1);

namespace App\Sleep\Domain;

use DomainException;

final class SleepAlreadyCompleted extends DomainException
{
}
