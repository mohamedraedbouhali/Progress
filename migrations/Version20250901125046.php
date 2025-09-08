<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250901125046 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CA9A34590F');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CA9A34590F FOREIGN KEY (opportunity_id) REFERENCES opportunity (id)');
        $this->addSql('ALTER TABLE notification DROP INDEX idx_bf5476ca92f3c70');
        $this->addSql('ALTER TABLE notification ADD INDEX IDX_BF5476CAE92F8F78 (opportunity_id)');
        $this->addSql('ALTER TABLE opportunity ADD notified_to_technician TINYINT(1) DEFAULT 0 NOT NULL, DROP files, DROP created_at, DROP notified_at, DROP needs_technical_review, DROP technical_status, DROP technical_comment, DROP technical_review_date');
        $this->addSql('ALTER TABLE opportunity_declined_technicians DROP INDEX idx_opportunity');
        $this->addSql('ALTER TABLE opportunity_declined_technicians ADD INDEX IDX_B3D51DFD9A34590F (opportunity_id)');
        $this->addSql('ALTER TABLE opportunity_declined_technicians DROP INDEX idx_user');
        $this->addSql('ALTER TABLE opportunity_declined_technicians ADD INDEX IDX_B3D51DFDA76ED395 (user_id)');
        $this->addSql('ALTER TABLE opportunity_file DROP INDEX idx_d128b7769a34590f');
        $this->addSql('ALTER TABLE opportunity_file ADD INDEX IDX_70DD4F2D9A34590F (opportunity_id)');
        $this->addSql('ALTER TABLE opportunity_file DROP INDEX idx_d128b776a76ed395');
        $this->addSql('ALTER TABLE opportunity_file ADD INDEX IDX_70DD4F2DA2B28FE8 (uploaded_by_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE notification DROP INDEX IDX_BF5476CAE92F8F78');
        $this->addSql('ALTER TABLE notification ADD INDEX idx_bf5476ca92f3c70 (opportunity_id)');
        $this->addSql('ALTER TABLE opportunity ADD files JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', ADD created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL, ADD notified_at DATETIME DEFAULT NULL, ADD needs_technical_review TINYINT(1) DEFAULT 0, ADD technical_status VARCHAR(50) DEFAULT NULL, ADD technical_comment TEXT DEFAULT NULL, ADD technical_review_date DATETIME DEFAULT NULL, DROP notified_to_technician');
        $this->addSql('ALTER TABLE opportunity_declined_technicians DROP INDEX IDX_B3D51DFD9A34590F');
        $this->addSql('ALTER TABLE opportunity_declined_technicians ADD INDEX idx_opportunity (opportunity_id)');
        $this->addSql('ALTER TABLE opportunity_declined_technicians DROP INDEX IDX_B3D51DFDA76ED395');
        $this->addSql('ALTER TABLE opportunity_declined_technicians ADD INDEX idx_user (user_id)');
        $this->addSql('ALTER TABLE opportunity_file DROP INDEX IDX_70DD4F2D9A34590F');
        $this->addSql('ALTER TABLE opportunity_file ADD INDEX idx_d128b7769a34590f (opportunity_id)');
        $this->addSql('ALTER TABLE opportunity_file DROP INDEX IDX_70DD4F2DA2B28FE8');
        $this->addSql('ALTER TABLE opportunity_file ADD INDEX idx_d128b776a76ed395 (uploaded_by_id)');
    }
}
