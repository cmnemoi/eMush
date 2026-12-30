import { EndCauseEnum } from "@/enums/endcause.enum";
import { COUNTED_SHIP_HIGHLIGHTS, ShipHighlightEnum } from "@/enums/ship_highlight.enum";

export type ShipHighlight = {
    key: ShipHighlightEnum;
    count: integer | null;
};

export type ShipHistoryEntry = {
    character: string;
    dayDeath: integer;
    cycleDeath: integer;
    highlights: ShipHighlight[];
    triumph: `${integer} :triumph:` | `${integer} :triumph_mush:`;
    endCause: string;
    endCauseKey: string;
    shipEndDay: integer;
    shipEndCycle: integer;
    shipEndCauseKey: string;
    isMush: boolean;
    daedalusId: integer;
};

export type ShipHistory = {
    data: ShipHistoryEntry[];
    totalItems: integer;
};

export enum ComparisonOperator {
    GREATER_OR_EQUAL = 'gte',
    LESS_OR_EQUAL = 'lte',
    EQUAL = 'eq'
}

export const COMPARISON_OPERATOR_SYMBOLS: Record<ComparisonOperator, string> = {
    [ComparisonOperator.GREATER_OR_EQUAL]: '≥',
    [ComparisonOperator.LESS_OR_EQUAL]: '≤',
    [ComparisonOperator.EQUAL]: '='
};

export type NumberFilter = {
    operator: ComparisonOperator;
    value: integer | null;
};

export type ToggleableNumberFilter = {
    enabled: boolean;
    count: NumberFilter;
};

export type HighlightCountFilter = ToggleableNumberFilter & {
    highlight: ShipHighlightEnum;
};

/** Sortable fields of a ship history, besides its counted highlights. */
export enum ShipHistorySortField {
    FINISHED_AT = 'finished_at',
    SHIP_DAYS = 'ship_days',
    PLAYER_DAYS = 'player_days',
    TRIUMPH = 'triumph'
}

export type ShipHistorySortCriterion = ShipHistorySortField | ShipHighlightEnum;

export enum SortDirection {
    ASCENDING = 'asc',
    DESCENDING = 'desc'
}

export interface ShipHistorySort {
    criterion: ShipHistorySortCriterion;
    direction: SortDirection;
}

export type ShipHistoryFilters = {
    shipDays: NumberFilter;
    playerDays: NumberFilter;
    shipEndCause: EndCauseEnum | null;
    playerEndCause: EndCauseEnum | null;
    wasMush: boolean | null;
    triumph: ToggleableNumberFilter;
    highlightCounts: HighlightCountFilter[];
    achievedHighlights: ShipHighlightEnum[];
    missedHighlights: ShipHighlightEnum[];
    sharedWithViewer: boolean | null;
    sort: ShipHistorySort;
};

function emptyNumberFilter(): NumberFilter {
    return { operator: ComparisonOperator.GREATER_OR_EQUAL, value: null };
}

export function atLeastOneNumberFilter(): NumberFilter {
    return { operator: ComparisonOperator.GREATER_OR_EQUAL, value: 1 };
}

function disabledToggleableNumberFilter(): ToggleableNumberFilter {
    return { enabled: false, count: atLeastOneNumberFilter() };
}

// Cycles a presence filter: not filtered (null) -> present (true) -> absent (false) -> not filtered.
export function nextPresence(presence: boolean | null): boolean | null {
    if (presence === null) {
        return true;
    }
    return presence ? false : null;
}

export function emptyShipHistoryFilters(): ShipHistoryFilters {
    return {
        shipDays: emptyNumberFilter(),
        playerDays: emptyNumberFilter(),
        shipEndCause: null,
        playerEndCause: null,
        wasMush: null,
        triumph: disabledToggleableNumberFilter(),
        highlightCounts: COUNTED_SHIP_HIGHLIGHTS.map(highlight => ({ highlight, ...disabledToggleableNumberFilter() })),
        achievedHighlights: [],
        missedHighlights: [],
        sharedWithViewer: null,
        sort: { criterion: ShipHistorySortField.FINISHED_AT, direction: SortDirection.DESCENDING }
    };
}

export type ShipHistoryFilterOptions = {
    shipEndCauses: string[];
    playerEndCauses: string[];
    highlights: string[];
};

export type CharacterSkillPicks = {
    key: string;
    name: string;
    count: integer;
};

export type CharacterActivity = {
    character: string;
    cycles: integer;
    ships: integer;
    skills: CharacterSkillPicks[];
};

export type User = {
    id: integer;
    userId: string;
    username: string;
    likeToBeMush: boolean|null;
}
