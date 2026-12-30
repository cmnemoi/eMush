import { ShipHighlightEnum } from "@/enums/ship_highlight.enum";
import { ComparisonOperator, HighlightCountFilter, NumberFilter, ShipHistoryFilters, ShipHistorySort, ShipHistorySortField, SortDirection, ToggleableNumberFilter } from "./models";

type NumberFilterParam = { operator: ComparisonOperator; value: integer };
type HighlightCountParam = NumberFilterParam & { highlight: ShipHighlightEnum };

/** Query string parameters of the ships history endpoint. Filters left blank and default sort are omitted. */
export function toShipHistoryQueryParams(filters: ShipHistoryFilters): Record<string, unknown> {
    return {
        shipDays: toNumberFilterParam(filters.shipDays),
        playerDays: toNumberFilterParam(filters.playerDays),
        shipEndCause: filters.shipEndCause ?? undefined,
        playerEndCause: filters.playerEndCause ?? undefined,
        wasMush: filters.wasMush ?? undefined,
        triumph: toToggleableNumberFilterParam(filters.triumph),
        highlightCounts: toHighlightCountParams(filters.highlightCounts),
        achievedHighlights: filters.achievedHighlights,
        missedHighlights: filters.missedHighlights,
        sharedWithViewer: filters.sharedWithViewer ?? undefined,
        ...toSortParams(filters.sort)
    };
}

function toSortParams({ criterion, direction }: ShipHistorySort): Record<string, unknown> {
    return {
        sortBy: criterion === ShipHistorySortField.FINISHED_AT ? undefined : criterion,
        sortDirection: direction === SortDirection.DESCENDING ? undefined : direction
    };
}

function toNumberFilterParam(filter: NumberFilter): NumberFilterParam | undefined {
    if (filter.value === null) {
        return undefined;
    }

    return { operator: filter.operator, value: filter.value };
}

function toToggleableNumberFilterParam(filter: ToggleableNumberFilter): NumberFilterParam | undefined {
    return filter.enabled ? toNumberFilterParam(filter.count) : undefined;
}

function toHighlightCountParams(highlightCounts: HighlightCountFilter[]): HighlightCountParam[] {
    return highlightCounts.flatMap(highlightCount => {
        const param = toToggleableNumberFilterParam(highlightCount);

        return param === undefined ? [] : [{ highlight: highlightCount.highlight, ...param }];
    });
}
