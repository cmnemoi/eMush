<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201235919 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE disease_consummable_config DROP cures_name');
        $this->addSql('ALTER TABLE disease_consummable ADD healthy_duration INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE disease_consummable_config ADD healthy_food INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE disease_consummable_config DROP healthy_food');
        $this->addSql('ALTER TABLE disease_consummable DROP healthy_duration');
        $this->addSql('ALTER TABLE disease_consummable_config ADD cures_name TEXT NOT NULL');
        $this->addSql('COMMENT ON COLUMN disease_consummable_config.cures_name IS \'(DC2Type:array)\'');
    }
}
