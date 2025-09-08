<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250901111750 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE technician_file (id INT AUTO_INCREMENT NOT NULL, opportunity_id INT NOT NULL, uploaded_by_id INT DEFAULT NULL, filename VARCHAR(255) NOT NULL, original_name VARCHAR(255) NOT NULL, mime_type VARCHAR(100) NOT NULL, file_size INT NOT NULL, uploaded_at DATETIME NOT NULL, decision VARCHAR(20) DEFAULT \'pending\' NOT NULL, INDEX IDX_4357FD129A34590F (opportunity_id), INDEX IDX_4357FD12A2B28FE8 (uploaded_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE technician_file ADD CONSTRAINT FK_4357FD129A34590F FOREIGN KEY (opportunity_id) REFERENCES opportunity (id)');
        $this->addSql('ALTER TABLE technician_file ADD CONSTRAINT FK_4357FD12A2B28FE8 FOREIGN KEY (uploaded_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE notification RENAME INDEX idx_bf5476ca92f3c70 TO IDX_BF5476CAE92F8F78');
        $this->addSql('ALTER TABLE opportunity DROP FOREIGN KEY fk_opportunity_reviewed_by');
        $this->addSql('DROP INDEX fk_opportunity_reviewed_by ON opportunity');
        $this->addSql('ALTER TABLE opportunity DROP files, DROP created_at, DROP notified_at, DROP needs_technical_review, DROP technical_status, DROP technical_comment, DROP technical_review_date, CHANGE reviewed_by_id assigned_technician_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE opportunity ADD CONSTRAINT FK_8389C3D75CF77DD3 FOREIGN KEY (assigned_technician_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_8389C3D75CF77DD3 ON opportunity (assigned_technician_id)');
        $this->addSql('ALTER TABLE opportunity_file RENAME INDEX idx_d128b7769a34590f TO IDX_70DD4F2D9A34590F');
        $this->addSql('ALTER TABLE opportunity_file RENAME INDEX idx_d128b776a76ed395 TO IDX_70DD4F2DA2B28FE8');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE technician_file DROP FOREIGN KEY FK_4357FD129A34590F');
        $this->addSql('ALTER TABLE technician_file DROP FOREIGN KEY FK_4357FD12A2B28FE8');
        $this->addSql('DROP TABLE technician_file');
        $this->addSql('ALTER TABLE notification RENAME INDEX idx_bf5476cae92f8f78 TO IDX_BF5476CA92F3C70');
        $this->addSql('ALTER TABLE opportunity DROP FOREIGN KEY FK_8389C3D75CF77DD3');
        $this->addSql('DROP INDEX IDX_8389C3D75CF77DD3 ON opportunity');
        $this->addSql('ALTER TABLE opportunity ADD files JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', ADD created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL, ADD notified_at DATETIME DEFAULT NULL, ADD needs_technical_review TINYINT(1) DEFAULT 0, ADD technical_status VARCHAR(50) DEFAULT NULL, ADD technical_comment TEXT DEFAULT NULL, ADD technical_review_date DATETIME DEFAULT NULL, CHANGE assigned_technician_id reviewed_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE opportunity ADD CONSTRAINT fk_opportunity_reviewed_by FOREIGN KEY (reviewed_by_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX fk_opportunity_reviewed_by ON opportunity (reviewed_by_id)');
        $this->addSql('ALTER TABLE opportunity_file RENAME INDEX idx_70dd4f2da2b28fe8 TO IDX_D128B776A76ED395');
        $this->addSql('ALTER TABLE opportunity_file RENAME INDEX idx_70dd4f2d9a34590f TO IDX_D128B7769A34590F');
    }
}
