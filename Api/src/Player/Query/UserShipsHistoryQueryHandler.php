<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Doctrine\DBAL\Connection;
use Mush\Player\ViewModel\UserShipsHistoryViewModel;

final readonly class UserShipsHistoryQueryHandler
{
    public function __construct(private Connection $connection) {}

    public function execute(UserShipsHistoryQuery $query): array
    {
        $results = $this->getShipsHistoryData($query);

        return [
            'data' => array_map(static fn (array $row) => UserShipsHistoryViewModel::fromQueryRow($row), $results),
            'totalItems' => $this->getTotalCount($query),
        ];
    }

    private function getShipsHistoryData(UserShipsHistoryQuery $query): array
    {
        $sql
        = 'SELECT
            character_config.character_name AS character_name,
            closed_player.day_death AS day_death,
            closed_player.cycle_death AS cycle_death,
            daedalus_info.daedalus_statistics_explorations_started AS nb_explorations,
            CASE
            WHEN
                daedalus_info.daedalus_projects_statistics_neron_projets_completed LIKE \'a:%:{%\' THEN
                split_part(daedalus_info.daedalus_projects_statistics_neron_projets_completed, \':\', 2)::integer
            ELSE 0 END AS nb_projects,
            CASE
            WHEN
                daedalus_info.daedalus_projects_statistics_research_projets_completed LIKE \'a:%:{%\' THEN
                split_part(daedalus_info.daedalus_projects_statistics_research_projets_completed, \':\', 2)::integer
            ELSE 0 END AS nb_researches,
            daedalus_info.daedalus_statistics_mush_amount AS mush_amount,
            daedalus_info.daedalus_statistics_starmap_fragments_found AS starmap_fragments_found,
            daedalus_info.daedalus_statistics_mankarog_kill_count AS mankarog_kill_count,
            daedalus_info.daedalus_statistics_rocket_launched AS rocket_launched,
            daedalus_info.daedalus_statistics_treasure_hunt_completed AS treasure_hunt_completed,
            (daedalus_info.daedalus_projects_statistics_pilgred_projets_completed LIKE \'%"pilgred"%\') AS pilgred_completed,
            (daedalus_info.daedalus_projects_statistics_neron_projets_completed LIKE \'%"plasma_shield"%\') AS plasma_shield_completed,
            (daedalus_info.daedalus_projects_statistics_research_projets_completed LIKE \'%"retro_fungal_serum"%\') AS rfs_completed,
            closed_player.triumph AS triumph,
            closed_player.end_cause AS end_cause,
            daedalus_closed.end_day AS ship_end_day,
            daedalus_closed.end_cycle AS ship_end_cycle,
            daedalus_closed.end_cause AS ship_end_cause,
            daedalus_closed.id AS daedalus_id,
            closed_player.is_mush AS was_mush
        FROM users
        INNER JOIN player_info
        ON users.id = player_info.user_id
        INNER JOIN closed_player
        ON player_info.closed_player_id = closed_player.id
        INNER JOIN daedalus_closed
        ON closed_player.closed_daedalus_id = daedalus_closed.id
        INNER JOIN daedalus_info
        ON daedalus_closed.id = daedalus_info.closed_daedalus_id
        INNER JOIN character_config
        ON player_info.character_config_id = character_config.id
        WHERE users.user_id = :user_id
        AND daedalus_closed.finished_at IS NOT NULL
        ORDER BY closed_player.finished_at DESC
        LIMIT :items_per_page
        OFFSET :offset';

        $params = [
            'user_id' => $query->userId,
            'items_per_page' => $query->itemsPerPage,
            'offset' => ($query->page - 1) * $query->itemsPerPage,
        ];

        return $this->connection->executeQuery($sql, $params)->fetchAllAssociative();
    }

    private function getTotalCount(UserShipsHistoryQuery $query): int
    {
        $countSql = 'SELECT COUNT(*) AS total
        FROM users
        INNER JOIN player_info
        ON users.id = player_info.user_id
        INNER JOIN closed_player
        ON player_info.closed_player_id = closed_player.id
        INNER JOIN daedalus_closed
        ON closed_player.closed_daedalus_id = daedalus_closed.id
        WHERE users.user_id = :user_id
        AND daedalus_closed.is_cheater = FALSE';

        $countParams = [
            'user_id' => $query->userId,
        ];

        return (int) $this->connection->executeQuery($countSql, $countParams)->fetchOne();
    }
}
