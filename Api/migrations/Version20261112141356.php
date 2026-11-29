<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261112141356 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE disease_consummable_config DROP cures_chances');
        $this->addSql('ALTER TABLE disease_player ADD received_medication BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE disease_consummable_config ADD cures_chances TEXT NOT NULL');
        $this->addSql('COMMENT ON COLUMN disease_consummable_config.cures_chances IS \'(DC2Type:array)\'');
        $this->addSql('ALTER TABLE disease_player DROP received_medication');
    }
}
