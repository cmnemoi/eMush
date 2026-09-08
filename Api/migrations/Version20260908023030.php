<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260908023030 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX alert_daedalus_id_name_idx ON alert (daedalus_id, name)');
        $this->addSql('CREATE INDEX communication_channel_daedalus_info_id_scope_idx ON communication_channel (daedalus_info_id, scope)');
        $this->addSql('CREATE INDEX game_equipment_place_id_name_idx ON game_equipment (place_id, name)');
        $this->addSql('CREATE INDEX game_equipment_player_id_name_idx ON game_equipment (player_id, name)');
        $this->addSql('CREATE INDEX message_channel_id_updated_at_idx ON message (channel_id, updated_at)');
        $this->addSql('CREATE INDEX room_log_daedalus_info_id_place_created_at_idx ON room_log (daedalus_info_id, place, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX communication_channel_daedalus_info_id_scope_idx');
        $this->addSql('DROP INDEX game_equipment_place_id_name_idx');
        $this->addSql('DROP INDEX game_equipment_player_id_name_idx');
        $this->addSql('DROP INDEX room_log_daedalus_info_id_place_created_at_idx');
        $this->addSql('DROP INDEX alert_daedalus_id_name_idx');
        $this->addSql('DROP INDEX message_channel_id_updated_at_idx');
    }
}
