<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250902000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add notified_to_technician column to opportunity table';
    }

    public function up(Schema $schema): void
    {
        // Add the notified_to_technician column to the opportunity table
        $this->addSql('ALTER TABLE opportunity ADD notified_to_technician TINYINT(1) NOT NULL DEFAULT 0');
    }

    public function down(Schema $schema): void
    {
        // Remove the notified_to_technician column from the opportunity table
        $this->addSql('ALTER TABLE opportunity DROP notified_to_technician');
    }
}