<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250903000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add assigned_technician_id column to opportunity table';
    }

    public function up(Schema $schema): void
    {
        // Add the assigned_technician_id column to the opportunity table if it doesn't exist
        $this->addSql('ALTER TABLE opportunity ADD assigned_technician_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE opportunity ADD CONSTRAINT FK_8389C3D75CF77DD3 FOREIGN KEY (assigned_technician_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_8389C3D75CF77DD3 ON opportunity (assigned_technician_id)');
    }

    public function down(Schema $schema): void
    {
        // Remove the assigned_technician_id column from the opportunity table
        $this->addSql('ALTER TABLE opportunity DROP FOREIGN KEY FK_8389C3D75CF77DD3');
        $this->addSql('DROP INDEX IDX_8389C3D75CF77DD3 ON opportunity');
        $this->addSql('ALTER TABLE opportunity DROP assigned_technician_id');
    }
}