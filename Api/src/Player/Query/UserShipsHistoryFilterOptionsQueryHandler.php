<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Doctrine\DBAL\Connection;
use Mush\Player\Enum\ShipHighlightEnum;
use Mush\Player\ViewModel\UserShipsHistoryFilterOptionsViewModel;

/**
 * Return filters that apply to a given ship history.
 */
final readonly class UserShipsHistoryFilterOptionsQueryHandler
{
    public function __construct(private Connection $connection) {}

    public function execute(UserShipsHistoryFilterOptionsQuery $query): UserShipsHistoryFilterOptionsViewModel
    {
        return new UserShipsHistoryFilterOptionsViewModel(
            shipEndCauses: $this->getDistinct('ship_end_cause', $query),
            playerEndCauses: $this->getDistinct('end_cause', $query),
            highlights: $this->getHighlightsHappenedAtLeastOnce($query),
        );
    }

    /**
     * @return string[]
     */
    private function getDistinct(string $column, UserShipsHistoryFilterOptionsQuery $query): array
    {
        $sql = \sprintf(
            'WITH ships_history AS (%1$s)
            SELECT DISTINCT %2$s
            FROM ships_history
            ORDER BY %2$s',
            UserShipsHistorySql::BASE,
            $column,
        );

        return $this->connection->executeQuery($sql, ['user_id' => $query->userId])->fetchFirstColumn();
    }

    /**
     * @return string[]
     */
    private function getHighlightsHappenedAtLeastOnce(UserShipsHistoryFilterOptionsQuery $query): array
    {
        $highlights = [...ShipHighlightEnum::getCounted(), ...ShipHighlightEnum::getUncounted()];
        $sql = \sprintf(
            'WITH ships_history AS (%1$s)
            SELECT %2$s
            FROM ships_history',
            UserShipsHistorySql::BASE,
            implode(', ', array_map($this->happenedAtLeastOnceSql(...), $highlights)),
        );

        $happened = $this->connection->executeQuery($sql, ['user_id' => $query->userId])->fetchAssociative();
        if ($happened === false) {
            throw new \LogicException('Ships history highlights query returned no row.');
        }

        return array_values(array_filter(
            array_map(static fn (ShipHighlightEnum $highlight) => $highlight->value, $highlights),
            static fn (string $highlight) => (bool) $happened[$highlight],
        ));
    }

    private function happenedAtLeastOnceSql(ShipHighlightEnum $highlight): string
    {
        $column = UserShipsHistorySql::highlightColumn($highlight);
        $happened = \in_array($highlight, ShipHighlightEnum::getCounted(), true) ? \sprintf('%s > 0', $column) : $column;

        return \sprintf('COALESCE(BOOL_OR(%s), FALSE) AS %s', $happened, $highlight->value);
    }
}
