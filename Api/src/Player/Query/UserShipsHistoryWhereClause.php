<?php

declare(strict_types=1);

namespace Mush\Player\Query;

use Mush\Player\Enum\ShipHighlightEnum;

final class UserShipsHistoryWhereClause
{
    /** @var string[] */
    private array $conditions = ['TRUE'];
    private array $params = [];

    private function __construct() {}

    public static function fromQuery(UserShipsHistoryQuery $query): self
    {
        $whereClause = new self();
        $whereClause->addNumberFilter('ship_end_day', $query->shipDays);
        $whereClause->addNumberFilter('day_death', $query->playerDays);
        $whereClause->addEqualityFilter('ship_end_cause', $query->shipEndCause);
        $whereClause->addEqualityFilter('end_cause', $query->playerEndCause);
        $whereClause->addBooleanFilter('was_mush', $query->wasMush);
        $whereClause->addNumberFilter('triumph', $query->triumph);
        $whereClause->addHighlightCountFilters($query->highlightCounts);
        $whereClause->addHighlightPresenceFilters($query->achievedHighlights, true);
        $whereClause->addHighlightPresenceFilters($query->missedHighlights, false);
        $whereClause->addViewerAboardFilter($query->sharedWithViewer, $query->viewerUserId);

        return $whereClause;
    }

    public function sql(): string
    {
        return implode(' AND ', $this->conditions);
    }

    public function params(): array
    {
        return $this->params;
    }

    private function addNumberFilter(string $column, ?NumberFilter $filter): void
    {
        if ($filter === null) {
            return;
        }

        $this->addCondition($column, $filter->operator->toSql(), $filter->value);
    }

    private function addEqualityFilter(string $column, ?string $value): void
    {
        if ($value === null) {
            return;
        }

        $this->addCondition($column, '=', $value);
    }

    private function addBooleanFilter(string $column, ?bool $expected): void
    {
        if ($expected === null) {
            return;
        }

        $this->conditions[] = \sprintf('%s IS %s', $column, $expected ? 'TRUE' : 'FALSE');
    }

    /**
     * @param HighlightCountFilter[] $filters
     */
    private function addHighlightCountFilters(array $filters): void
    {
        foreach ($filters as $filter) {
            $this->addNumberFilter(UserShipsHistorySql::highlightColumn($filter->highlight), $filter->toNumberFilter());
        }
    }

    /**
     * @param ShipHighlightEnum[] $highlights
     */
    private function addHighlightPresenceFilters(array $highlights, bool $present): void
    {
        foreach ($highlights as $highlight) {
            $this->addBooleanFilter(UserShipsHistorySql::highlightColumn($highlight), $present);
        }
    }

    private function addViewerAboardFilter(?bool $expected, ?string $viewerUserId): void
    {
        if ($expected === null) {
            return;
        }

        $this->conditions[] = \sprintf('%s%s', $expected ? '' : 'NOT ', UserShipsHistorySql::VIEWER_ABOARD);
        $this->params['viewer_user_id'] = $viewerUserId;
    }

    private function addCondition(string $column, string $sqlOperator, int|string $value): void
    {
        $param = \sprintf('filter_%d', \count($this->params));

        $this->conditions[] = \sprintf('%s %s :%s', $column, $sqlOperator, $param);
        $this->params[$param] = $value;
    }
}
