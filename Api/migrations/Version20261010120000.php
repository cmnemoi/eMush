<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261010120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE daedalus_info ADD daedalus_statistics_starmap_fragments_found INT NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE daedalus_info ADD daedalus_statistics_treasure_hunt_completed BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE daedalus_info ADD daedalus_statistics_mankarog_kill_count INT NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE daedalus_info ADD daedalus_statistics_rocket_launched INT NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE closed_player ADD human_skills JSON DEFAULT \'[]\' NOT NULL');
        $this->addSql('ALTER TABLE closed_player ADD mush_skills JSON DEFAULT \'[]\' NOT NULL');

        $this->addSql($this->treasureHuntBackfillSql());
        $this->addSql($this->skillsBackfillSql('human_skills', 'NOT IN'));
        $this->addSql($this->skillsBackfillSql('mush_skills', 'IN'));
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE closed_player DROP mush_skills');
        $this->addSql('ALTER TABLE closed_player DROP human_skills');
        $this->addSql('ALTER TABLE daedalus_info DROP daedalus_statistics_rocket_launched');
        $this->addSql('ALTER TABLE daedalus_info DROP daedalus_statistics_mankarog_kill_count');
        $this->addSql('ALTER TABLE daedalus_info DROP daedalus_statistics_treasure_hunt_completed');
        $this->addSql('ALTER TABLE daedalus_info DROP daedalus_statistics_starmap_fragments_found');
    }

    /**
     * Allow backfilling the skills of currently running ships.
     *
     * We cannot backfill from ended ship since the skills were not saved in
     * ClosedPlayer and are thus lost.
     */
    private function skillsBackfillSql(string $column, string $mushSkillsOperator): string
    {
        $mushSkills = "'anonymush','bacterophiliac','bypass','defacer','disheartening_contact','doorman','fertile','fungal_kitchen','green_jelly','hard_boiled','massive_mushification','mycelium_spirit','neron_depression','nightmarish','nimble_fingers','ninja','phagocyte','pyromaniac','saboteur','slimetrap','splashproof','traitor','transfer','trapper','epigenetics'";

        return <<<SQL
            UPDATE closed_player
            SET {$column} = player_skills.skills
            FROM (
                SELECT player_info.closed_player_id, json_agg(skill_config.name ORDER BY skill.created_at) AS skills
                FROM skill
                INNER JOIN skill_config ON skill.skill_config_id = skill_config.id
                INNER JOIN player_info ON player_info.player_id = skill.player_id
                WHERE skill_config.name {$mushSkillsOperator} ({$mushSkills})
                GROUP BY player_info.closed_player_id
            ) AS player_skills
            WHERE closed_player.id = player_skills.closed_player_id
            SQL;
    }

    /**
     * Allow backfilling the treasure hunt completion for closed ships.
     */
    private function treasureHuntBackfillSql(): string
    {
        return <<<'SQL'
            UPDATE daedalus_info
            SET daedalus_statistics_treasure_hunt_completed = TRUE
            WHERE closed_daedalus_id IN (
                SELECT pending_statistic.closed_daedalus_id
                FROM pending_statistic
                INNER JOIN statistic_config ON pending_statistic.config_id = statistic_config.id
                WHERE statistic_config.name = 'treasure_opened'
                UNION
                SELECT closed_player.closed_daedalus_id
                FROM closed_player
                WHERE closed_player.statistic_gains LIKE '%"treasure_opened"%'
            )
            SQL;
    }
}
