<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Mush\Achievement\Enum\StatisticEnum;
use Mush\Game\Enum\CharacterEnum;
use Mush\Player\ViewModel\CharacterActivityViewModel;
use Mush\Skill\Enum\SkillEnum;

final readonly class UserCharacterActivityQueryHandler
{
    public function __construct(private Connection $connection) {}

    /**
     * @return CharacterActivityViewModel[] Mush first, then every playable character, most played first
     */
    public function execute(UserCharacterActivityQuery $query): array
    {
        $cyclesByCharacter = $this->getCyclesByCharacter($query);
        $shipsByCharacter = $this->getShipsByCharacter($query);
        $skillsByCharacter = $this->getSkillsByCharacter($query);
        $selectableSkillsByCharacter = $this->getSelectableSkillsByCharacter();

        $activities = array_map(
            static fn (string $character) => new CharacterActivityViewModel(
                character: $character,
                cycles: $cyclesByCharacter[$character] ?? 0,
                ships: $shipsByCharacter[$character] ?? 0,
                skills: self::withUnpickedSkills(
                    $skillsByCharacter[$character] ?? [],
                    $selectableSkillsByCharacter[$character] ?? [],
                ),
            ),
            array_unique([
                ...CharacterEnum::getAllPlayable(),
                CharacterEnum::MUSH,
                ...array_keys($cyclesByCharacter),
                ...array_keys($shipsByCharacter),
                ...array_keys($skillsByCharacter),
            ]),
        );

        // Sort in this order: mush-first, then most cycle, then alphabetically.
        usort(
            $activities,
            static fn (CharacterActivityViewModel $a, CharacterActivityViewModel $b) => [$a->character !== CharacterEnum::MUSH, $b->cycles, $a->character] <=> [$b->character !== CharacterEnum::MUSH, $a->cycles, $b->character],
        );

        return $activities;
    }

    /**
     * @param array<string, int> $pickedSkills
     * @param string[]           $selectableSkills
     *
     * @return array<string, int> every selectable skill, most picked first then alphabetically
     */
    private static function withUnpickedSkills(array $pickedSkills, array $selectableSkills): array
    {
        $skills = [...array_fill_keys($selectableSkills, 0), ...$pickedSkills];
        uksort(
            $skills,
            static fn (string $a, string $b) => [$skills[$b], $a] <=> [$skills[$a], $b],
        );

        return $skills;
    }

    /**
     * @return array<string, string[]>
     */
    private function getSelectableSkillsByCharacter(): array
    {
        $sql = 'SELECT DISTINCT character_config.character_name AS character_name, skill_config.name AS skill
        FROM character_config
        INNER JOIN character_config_skill_config ON character_config.id = character_config_skill_config.character_config_id
        INNER JOIN skill_config ON character_config_skill_config.skill_config_id = skill_config.id';

        $selectableSkillsByCharacter = [
            CharacterEnum::MUSH => array_map(
                static fn (SkillEnum $skill) => $skill->value,
                SkillEnum::getMushSkills()->toArray(),
            ),
        ];
        foreach ($this->connection->executeQuery($sql)->fetchAllAssociative() as $row) {
            $selectableSkillsByCharacter[$row['character_name']][] = $row['skill'];
        }

        return $selectableSkillsByCharacter;
    }

    /**
     * @return array<string, int>
     */
    private function getCyclesByCharacter(UserCharacterActivityQuery $query): array
    {
        $sql = 'SELECT
            CASE WHEN statistic_config.name = :mush_cycles THEN CAST(:mush AS VARCHAR) ELSE statistic_config.name END AS character_name,
            statistic.count AS cycles
        FROM statistic
        INNER JOIN statistic_config ON statistic.config_id = statistic_config.id
        INNER JOIN users ON statistic.user_id = users.id
        WHERE users.user_id = :user_id
        AND statistic_config.name IN (:cycle_statistics)';

        $rows = $this->connection->executeQuery(
            $sql,
            [
                'user_id' => $query->userId,
                'mush' => CharacterEnum::MUSH,
                'mush_cycles' => StatisticEnum::MUSH_CYCLES->value,
                'cycle_statistics' => [...CharacterEnum::getAll(), StatisticEnum::MUSH_CYCLES->value],
            ],
            ['cycle_statistics' => ArrayParameterType::STRING],
        )->fetchAllAssociative();

        return array_map('intval', array_column($rows, 'cycles', 'character_name'));
    }

    /**
     * Get the number of finished ships the user played with each character, Mush included.
     *
     * A ship played as Mush counts both for the character and for Mush.
     *
     * @return array<string, int>
     */
    private function getShipsByCharacter(UserCharacterActivityQuery $query): array
    {
        $sql = 'SELECT character_config.character_name AS character_name, COUNT(*) AS ships
        FROM users
        INNER JOIN player_info ON users.id = player_info.user_id
        INNER JOIN closed_player ON player_info.closed_player_id = closed_player.id
        INNER JOIN daedalus_closed ON closed_player.closed_daedalus_id = daedalus_closed.id
        INNER JOIN character_config ON player_info.character_config_id = character_config.id
        WHERE users.user_id = :user_id
        AND daedalus_closed.finished_at IS NOT NULL
        AND daedalus_closed.is_cheater = FALSE
        GROUP BY character_config.character_name
        UNION ALL
        SELECT CAST(:mush AS VARCHAR) AS character_name, COUNT(*) AS ships
        FROM users
        INNER JOIN player_info ON users.id = player_info.user_id
        INNER JOIN closed_player ON player_info.closed_player_id = closed_player.id
        INNER JOIN daedalus_closed ON closed_player.closed_daedalus_id = daedalus_closed.id
        WHERE users.user_id = :user_id
        AND daedalus_closed.finished_at IS NOT NULL
        AND daedalus_closed.is_cheater = FALSE
        AND closed_player.is_mush = TRUE';

        $rows = $this->connection->executeQuery($sql, [
            'user_id' => $query->userId,
            'mush' => CharacterEnum::MUSH,
        ])->fetchAllAssociative();

        return array_map('intval', array_column($rows, 'ships', 'character_name'));
    }

    /**
     * Get the number of times the user picked each skill for each character, Mush included.
     *
     * Human skills are limited to the ones the character can pick (no mage book or learned skill).
     * Mush skills are counted as a character of their own, whatever character the player was.
     *
     * @return array<string, array<string, int>>
     */
    private function getSkillsByCharacter(UserCharacterActivityQuery $query): array
    {
        $sql = 'SELECT character_config.character_name AS character_name, skill.name AS skill, COUNT(*) AS picks
        FROM users
        INNER JOIN player_info ON users.id = player_info.user_id
        INNER JOIN closed_player ON player_info.closed_player_id = closed_player.id
        INNER JOIN daedalus_closed ON closed_player.closed_daedalus_id = daedalus_closed.id
        INNER JOIN character_config ON player_info.character_config_id = character_config.id
        CROSS JOIN LATERAL json_array_elements_text(closed_player.human_skills) AS skill(name)
        WHERE users.user_id = :user_id
        AND daedalus_closed.finished_at IS NOT NULL
        AND daedalus_closed.is_cheater = FALSE
        AND EXISTS (
            SELECT 1
            FROM character_config_skill_config
            INNER JOIN skill_config ON character_config_skill_config.skill_config_id = skill_config.id
            WHERE character_config_skill_config.character_config_id = player_info.character_config_id
            AND skill_config.name = skill.name
        )
        GROUP BY character_config.character_name, skill.name
        UNION ALL
        SELECT CAST(:mush AS VARCHAR) AS character_name, skill.name AS skill, COUNT(*) AS picks
        FROM users
        INNER JOIN player_info ON users.id = player_info.user_id
        INNER JOIN closed_player ON player_info.closed_player_id = closed_player.id
        INNER JOIN daedalus_closed ON closed_player.closed_daedalus_id = daedalus_closed.id
        CROSS JOIN LATERAL json_array_elements_text(closed_player.mush_skills) AS skill(name)
        WHERE users.user_id = :user_id
        AND daedalus_closed.finished_at IS NOT NULL
        AND daedalus_closed.is_cheater = FALSE
        GROUP BY skill.name';

        $rows = $this->connection->executeQuery($sql, [
            'user_id' => $query->userId,
            'mush' => CharacterEnum::MUSH,
        ])->fetchAllAssociative();

        $skillsByCharacter = [];
        foreach ($rows as $row) {
            $skillsByCharacter[$row['character_name']][$row['skill']] = (int) $row['picks'];
        }

        return $skillsByCharacter;
    }
}
