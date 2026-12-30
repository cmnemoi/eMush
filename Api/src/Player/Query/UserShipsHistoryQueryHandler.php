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
        $whereClause = UserShipsHistoryWhereClause::fromQuery($query);

        return [
            'data' => array_map(static fn (array $row) => UserShipsHistoryViewModel::fromQueryRow($row), $this->getShipsHistoryData($query, $whereClause)),
            'totalItems' => $this->getTotalCount($query, $whereClause),
        ];
    }

    private function getShipsHistoryData(UserShipsHistoryQuery $query, UserShipsHistoryWhereClause $whereClause): array
    {
        $sql = \sprintf(
            'WITH ships_history AS (%s)
            SELECT *
            FROM ships_history
            WHERE %s
            ORDER BY %s
            LIMIT :items_per_page
            OFFSET :offset',
            UserShipsHistorySql::BASE,
            $whereClause->sql(),
            UserShipsHistoryOrderClause::fromQuery($query)->sql(),
        );

        $params = [
            'user_id' => $query->userId,
            'items_per_page' => $query->itemsPerPage,
            'offset' => ($query->page - 1) * $query->itemsPerPage,
            ...$whereClause->params(),
        ];

        return $this->connection->executeQuery($sql, $params)->fetchAllAssociative();
    }

    private function getTotalCount(UserShipsHistoryQuery $query, UserShipsHistoryWhereClause $whereClause): int
    {
        $countSql = \sprintf(
            'WITH ships_history AS (%s)
            SELECT COUNT(*) AS total
            FROM ships_history
            WHERE %s',
            UserShipsHistorySql::BASE,
            $whereClause->sql(),
        );

        $countParams = [
            'user_id' => $query->userId,
            ...$whereClause->params(),
        ];

        return (int) $this->connection->executeQuery($countSql, $countParams)->fetchOne();
    }
}
