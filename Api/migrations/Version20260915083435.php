<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260915083435 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SEQUENCE skin_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE skin (id INT NOT NULL, character_config_id INT DEFAULT NULL, equipment_config_id INT DEFAULT NULL, place_config_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_279681E5E237E06 ON skin (name)');
        $this->addSql('CREATE INDEX IDX_279681EA38BA4B8 ON skin (character_config_id)');
        $this->addSql('CREATE INDEX IDX_279681EF6E640FA ON skin (equipment_config_id)');
        $this->addSql('CREATE INDEX IDX_279681E50408FFE ON skin (place_config_id)');
        $this->addSql('CREATE TABLE unlocked_skins (user_id INT NOT NULL, skin_id INT NOT NULL, PRIMARY KEY(user_id, skin_id))');
        $this->addSql('CREATE INDEX IDX_7CFB916AA76ED395 ON unlocked_skins (user_id)');
        $this->addSql('CREATE INDEX IDX_7CFB916AF404637F ON unlocked_skins (skin_id)');
        $this->addSql('ALTER TABLE skin ADD CONSTRAINT FK_279681EA38BA4B8 FOREIGN KEY (character_config_id) REFERENCES character_config (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE skin ADD CONSTRAINT FK_279681EF6E640FA FOREIGN KEY (equipment_config_id) REFERENCES equipment_config (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE skin ADD CONSTRAINT FK_279681E50408FFE FOREIGN KEY (place_config_id) REFERENCES place_config (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE unlocked_skins ADD CONSTRAINT FK_7CFB916AA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE unlocked_skins ADD CONSTRAINT FK_7CFB916AF404637F FOREIGN KEY (skin_id) REFERENCES skin (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE game_equipment ADD skin_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE game_equipment ADD CONSTRAINT FK_19E1481F404637F FOREIGN KEY (skin_id) REFERENCES skin (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_19E1481F404637F ON game_equipment (skin_id)');
        $this->addSql('ALTER TABLE player ADD skin_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE player ADD CONSTRAINT FK_98197A65F404637F FOREIGN KEY (skin_id) REFERENCES skin (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_98197A65F404637F ON player (skin_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game_equipment DROP CONSTRAINT FK_19E1481F404637F');
        $this->addSql('ALTER TABLE player DROP CONSTRAINT FK_98197A65F404637F');
        $this->addSql('DROP SEQUENCE skin_id_seq CASCADE');
        $this->addSql('ALTER TABLE skin DROP CONSTRAINT FK_279681EA38BA4B8');
        $this->addSql('ALTER TABLE skin DROP CONSTRAINT FK_279681EF6E640FA');
        $this->addSql('ALTER TABLE skin DROP CONSTRAINT FK_279681E50408FFE');
        $this->addSql('ALTER TABLE unlocked_skins DROP CONSTRAINT FK_7CFB916AA76ED395');
        $this->addSql('ALTER TABLE unlocked_skins DROP CONSTRAINT FK_7CFB916AF404637F');
        $this->addSql('DROP TABLE skin');
        $this->addSql('DROP TABLE unlocked_skins');
        $this->addSql('DROP INDEX IDX_19E1481F404637F');
        $this->addSql('ALTER TABLE game_equipment DROP skin_id');
        $this->addSql('DROP INDEX IDX_98197A65F404637F');
        $this->addSql('ALTER TABLE player DROP skin_id');
    }
}
