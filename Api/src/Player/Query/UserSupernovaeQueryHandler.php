<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Doctrine\DBAL\Connection;
use Mush\Player\ViewModel\UserSupernovaeViewModel;

final readonly class UserSupernovaeQueryHandler
{
    public function __construct(private Connection $connection) {}

    public function execute(UserSupernovaeQuery $query): UserSupernovaeViewModel
    {
        $sql = 'WITH ranked_players AS (
            SELECT player_info.user_id,
                ROW_NUMBER() OVER (
                    PARTITION BY closed_player.closed_daedalus_id
                    ORDER BY COALESCE(closed_player.triumph, closed_player.cycle_death) DESC, closed_player.id
                ) AS position
            FROM closed_player
            INNER JOIN player_info ON player_info.closed_player_id = closed_player.id
            INNER JOIN daedalus_closed ON closed_player.closed_daedalus_id = daedalus_closed.id
            WHERE daedalus_closed.finished_at IS NOT NULL
            AND daedalus_closed.is_cheater = FALSE
            AND closed_player.closed_daedalus_id IN (
                SELECT user_closed_player.closed_daedalus_id
                FROM closed_player AS user_closed_player
                INNER JOIN player_info AS user_player_info ON user_player_info.closed_player_id = user_closed_player.id
                INNER JOIN users AS user_filter ON user_player_info.user_id = user_filter.id
                WHERE user_filter.user_id = :user_id
            )
        )
        SELECT
            COUNT(*) FILTER (WHERE position = 1) AS gold,
            COUNT(*) FILTER (WHERE position = 2) AS silver,
            COUNT(*) FILTER (WHERE position = 3) AS bronze,
            COUNT(*) FILTER (WHERE position = 4) AS discovered,
            COUNT(*) FILTER (WHERE position BETWEEN 5 AND 7) AS special,
            COUNT(*) FILTER (WHERE position >= 8) AS normal
        FROM ranked_players
        INNER JOIN users ON ranked_players.user_id = users.id
        WHERE users.user_id = :user_id';

        $row = $this->connection->executeQuery($sql, ['user_id' => $query->userId])->fetchAssociative();
        if ($row === false) {
            throw new \LogicException('Supernovae query returned no row.');
        }

        return new UserSupernovaeViewModel(
            gold: (int) $row['gold'],
            silver: (int) $row['silver'],
            bronze: (int) $row['bronze'],
            discovered: (int) $row['discovered'],
            special: (int) $row['special'],
            normal: (int) $row['normal'],
        );
    }
}
