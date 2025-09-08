<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250829163000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add notified_at column to opportunity table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE opportunity ADD notified_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE opportunity MODIFY status VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE opportunity MODIFY created_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE opportunity DROP notified_at');
        $this->addSql('ALTER TABLE opportunity MODIFY status VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE opportunity MODIFY created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL');
    }
}
