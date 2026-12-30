<?php

declare(strict_types=1);

namespace Mush\Tests\unit\Player\Query;

use Mush\Player\Enum\SortDirectionEnum;
use Mush\Player\Query\UserShipsHistoryOrderClause;
use Mush\Player\Query\UserShipsHistoryQuery;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class UserShipsHistoryOrderClauseTest extends TestCase
{
    private const string TIE_BREAKER = 'player_finished_at DESC, daedalus_id DESC';

    public function testShouldSortByMostRecentShipsByDefault(): void
    {
        $query = new UserShipsHistoryQuery('user', 1, 10, 'fr');

        self::assertSame('player_finished_at DESC NULLS LAST, ' . self::TIE_BREAKER, UserShipsHistoryOrderClause::fromQuery($query)->sql());
    }

    public function testShouldSortDaysThenCycles(): void
    {
        self::assertSame(
            'ship_end_day ASC NULLS LAST, ship_end_cycle ASC NULLS LAST, ' . self::TIE_BREAKER,
            $this->whenSortingBy(UserShipsHistoryOrderClause::SHIP_DAYS, SortDirectionEnum::ASCENDING),
        );
    }

    public function testShouldSortByCountedHighlight(): void
    {
        self::assertSame(
            'spores_extracted DESC NULLS LAST, ' . self::TIE_BREAKER,
            $this->whenSortingBy('spores_extracted', SortDirectionEnum::DESCENDING),
        );
    }

    public function testShouldSupportEveryCriterion(): void
    {
        foreach (UserShipsHistoryOrderClause::getCriteria() as $criterion) {
            self::assertStringEndsWith(self::TIE_BREAKER, $this->whenSortingBy($criterion, SortDirectionEnum::DESCENDING));
        }
    }

    private function whenSortingBy(string $sortBy, SortDirectionEnum $direction): string
    {
        return UserShipsHistoryOrderClause::fromQuery(
            new UserShipsHistoryQuery('user', 1, 10, 'fr', sortBy: $sortBy, sortDirection: $direction)
        )->sql();
    }
}
