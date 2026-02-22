<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260222113000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add unique constraint for event natural key (name, date, location)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE UNIQUE INDEX uniq_event_name_date_location ON event (name, date, location)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_event_name_date_location');
    }
}
