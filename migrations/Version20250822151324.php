<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250822151324 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE notification RENAME INDEX idx_bf5476ca92f3c70 TO IDX_BF5476CAE92F8F78');
        $this->addSql('ALTER TABLE opportunity DROP files');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE notification RENAME INDEX idx_bf5476cae92f8f78 TO IDX_BF5476CA92F3C70');
        $this->addSql('ALTER TABLE opportunity ADD files JSON DEFAULT NULL COMMENT \'(DC2Type:json)\'');
    }
}
