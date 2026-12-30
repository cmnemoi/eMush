<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Player\Enum\ShipHighlightEnum;

/**
 * Finished ships of a user (bound to the :user_id parameter), one row per ship, before any filter.
 */
final class UserShipsHistorySql
{
    public const string BASE = 'SELECT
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
            daedalus_info.daedalus_statistics_spores_created AS spores_extracted,
            daedalus_info.daedalus_statistics_starmap_fragments_found AS starmap_fragments_found,
            daedalus_info.daedalus_statistics_mankarog_kill_count AS mankarog_kill_count,
            daedalus_info.daedalus_statistics_rocket_launched AS rocket_launched,
            daedalus_info.daedalus_statistics_treasure_hunt_completed AS treasure_hunt_completed,
            (daedalus_info.daedalus_projects_statistics_pilgred_projets_completed LIKE \'%"pilgred"%\') AS pilgred_completed,
            (daedalus_info.daedalus_projects_statistics_neron_projets_completed LIKE \'%"plasma_shield"%\') AS plasma_shield_completed,
            (daedalus_info.daedalus_projects_statistics_research_projets_completed LIKE \'%"retro_fungal_serum"%\') AS rfs_completed,
            closed_player.triumph AS triumph,
            closed_player.end_cause AS end_cause,
            closed_player.finished_at AS player_finished_at,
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
        AND daedalus_closed.finished_at IS NOT NULL';

    /**
     * Condition on a ship of the base query: the viewer (bound to the :viewer_user_id parameter) was aboard too.
     */
    public const string VIEWER_ABOARD = 'EXISTS (
            SELECT 1
            FROM users viewer_user
            INNER JOIN player_info viewer_player_info
            ON viewer_user.id = viewer_player_info.user_id
            INNER JOIN closed_player viewer_closed_player
            ON viewer_player_info.closed_player_id = viewer_closed_player.id
            WHERE viewer_user.user_id = :viewer_user_id
            AND viewer_closed_player.closed_daedalus_id = ships_history.daedalus_id
        )';

    /**
     * Column of the base query holding a filterable highlight: a count, or a boolean for uncounted highlights.
     */
    public static function highlightColumn(ShipHighlightEnum $highlight): string
    {
        return match ($highlight) {
            ShipHighlightEnum::MUSH => 'mush_amount',
            ShipHighlightEnum::SPORES_EXTRACTED => 'spores_extracted',
            ShipHighlightEnum::PROJECTS => 'nb_projects',
            ShipHighlightEnum::RESEARCHES => 'nb_researches',
            ShipHighlightEnum::PLASMA_SHIELD => 'plasma_shield_completed',
            ShipHighlightEnum::PILGRED => 'pilgred_completed',
            ShipHighlightEnum::RETRO_FUNGAL_SERUM => 'rfs_completed',
            ShipHighlightEnum::EXPLORATIONS => 'nb_explorations',
            ShipHighlightEnum::STARMAP_FRAGMENTS => 'starmap_fragments_found',
            ShipHighlightEnum::MANKAROG_KILLS => 'mankarog_kill_count',
            ShipHighlightEnum::ROCKETS_LAUNCHED => 'rocket_launched',
            ShipHighlightEnum::TREASURE_HUNT => 'treasure_hunt_completed',
            ShipHighlightEnum::DAY_15_REACHED,
            ShipHighlightEnum::DAY_20_REACHED,
            ShipHighlightEnum::DAY_30_REACHED => throw new \LogicException(\sprintf('Highlight %s cannot be filtered on.', $highlight->value)),
        };
    }
}
