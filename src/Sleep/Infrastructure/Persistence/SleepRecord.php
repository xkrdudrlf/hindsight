<?php

declare(strict_types=1);

namespace App\Sleep\Infrastructure\Persistence;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// One row of the sleep table. Infrastructure only: the domain never sees this class,
// and the repository translates between it and the Sleep aggregate.
#[ORM\Entity]
#[ORM\Table(name: 'sleep')]
// The partial index is created by hand in the migration. It is declared here only so that
// schema diffs do not try to drop it. The predicate must match how PostgreSQL stores it
// (pg_get_expr), or Doctrine sees a difference and recreates the index.
#[ORM\UniqueConstraint(name: self::ONE_OPEN_SLEEP_INDEX, columns: ['status'], options: ['where' => "((status)::text = 'open'::text)"])]
class SleepRecord
{
    public const string ONE_OPEN_SLEEP_INDEX = 'sleep_one_open';

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::GUID)]
        public string $id,
        #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
        public DateTimeImmutable $bedtime,
        #[ORM\Column(type: Types::STRING, length: 16)]
        public string $status,
        #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
        public ?DateTimeImmutable $wakeUp = null,
    ) {
    }
}
