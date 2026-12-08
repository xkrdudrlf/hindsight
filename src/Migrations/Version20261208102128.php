<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208102128 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the sleep table, with at most one open sleep';
    }

    public function up(Schema $schema): void
    {
        // Generated from SleepRecord's mapping.
        $this->addSql('CREATE TABLE sleep (id UUID NOT NULL, bedtime TIMESTAMP(0) WITH TIME ZONE NOT NULL, status VARCHAR(16) NOT NULL, wake_up TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, PRIMARY KEY (id))');

        // Added by hand: the mapping cannot describe these.
        $this->addSql("ALTER TABLE sleep ADD CONSTRAINT sleep_status_check CHECK (status IN ('open', 'completed', 'abandoned'))");
        // Rule 1 backed by the database: two simultaneous StartSleep requests cannot both leave an open sleep.
        $this->addSql("CREATE UNIQUE INDEX sleep_one_open ON sleep (status) WHERE status = 'open'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE sleep');
    }
}
