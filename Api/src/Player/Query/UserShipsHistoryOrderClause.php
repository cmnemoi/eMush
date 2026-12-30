<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Player\Enum\ShipHighlightEnum;
use Mush\Player\Enum\SortDirectionEnum;

final readonly class UserShipsHistoryOrderClause
{
    public const string FINISHED_AT = 'finished_at';
    public const string SHIP_DAYS = 'ship_days';
    public const string PLAYER_DAYS = 'player_days';
    public const string TRIUMPH = 'triumph';

    /** Most recent ships first when they are equal on the sorted columns, so that pagination is stable. */
    private const string TIE_BREAKER = 'player_finished_at DESC, daedalus_id DESC';

    private function __construct(private string $sortBy, private SortDirectionEnum $direction) {}

    public static function fromQuery(UserShipsHistoryQuery $query): self
    {
        return new self($query->sortBy, $query->sortDirection);
    }

    /**
     * Criteria a history can be sorted by: dates, days, triumph and every counted highlight.
     *
     * @return string[]
     */
    public static function getCriteria(): array
    {
        return [
            self::FINISHED_AT,
            self::SHIP_DAYS,
            self::PLAYER_DAYS,
            self::TRIUMPH,
            ...array_map(static fn (ShipHighlightEnum $highlight) => $highlight->value, ShipHighlightEnum::getCounted()),
        ];
    }

    public function sql(): string
    {
        return implode(', ', [...array_map($this->sortedColumnSql(...), $this->columns()), self::TIE_BREAKER]);
    }

    private function sortedColumnSql(string $column): string
    {
        return \sprintf('%s %s NULLS LAST', $column, $this->direction->toSql());
    }

    /**
     * @return string[]
     */
    private function columns(): array
    {
        return match ($this->sortBy) {
            self::FINISHED_AT => ['player_finished_at'],
            self::SHIP_DAYS => ['ship_end_day', 'ship_end_cycle'],
            self::PLAYER_DAYS => ['day_death', 'cycle_death'],
            self::TRIUMPH => ['triumph'],
            default => [UserShipsHistorySql::highlightColumn(ShipHighlightEnum::from($this->sortBy))],
        };
    }
}
