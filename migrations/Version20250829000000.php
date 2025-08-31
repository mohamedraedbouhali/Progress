<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250829000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creates the missing opportunity_file table';
    }

    public function up(Schema $schema): void
    {
        // Skip if table already exists
        $this->abortIf(
            $this->connection->executeQuery('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = "opportunity_file"')->fetchOne() > 0,
            'Table opportunity_file already exists.'
        );
        
        // Create opportunity_file table
        $this->addSql('CREATE TABLE opportunity_file (
            id INT AUTO_INCREMENT NOT NULL,
            opportunity_id INT NOT NULL,
            uploaded_by_id INT DEFAULT NULL,
            filename VARCHAR(255) NOT NULL,
            original_filename VARCHAR(255) NOT NULL,
            mime_type VARCHAR(100) NOT NULL,
            file_size INT NOT NULL,
            uploaded_at DATETIME NOT NULL,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        
        // Add foreign key constraints
        $this->addSql('ALTER TABLE opportunity_file ADD CONSTRAINT FK_D128B7769A34590F FOREIGN KEY (opportunity_id) REFERENCES opportunity (id)');
        $this->addSql('ALTER TABLE opportunity_file ADD CONSTRAINT FK_D128B776A76ED395 FOREIGN KEY (uploaded_by_id) REFERENCES user (id)');
        
        // Add indexes
        $this->addSql('CREATE INDEX IDX_D128B7769A34590F ON opportunity_file (opportunity_id)');
        $this->addSql('CREATE INDEX IDX_D128B776A76ED395 ON opportunity_file (uploaded_by_id)');
    }

    public function down(Schema $schema): void
    {
        // Drop foreign keys first
        $this->addSql('ALTER TABLE opportunity_file DROP FOREIGN KEY FK_D128B7769A34590F');
        $this->addSql('ALTER TABLE opportunity_file DROP FOREIGN KEY FK_D128B776A76ED395');
        
        // Drop table
        $this->addSql('DROP TABLE opportunity_file');
    }
}