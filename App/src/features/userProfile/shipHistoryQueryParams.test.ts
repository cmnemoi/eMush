import { describe, expect, it } from "vitest";
import qs from "qs";
import { EndCauseEnum } from "@/enums/endcause.enum";
import { ShipHighlightEnum } from "@/enums/ship_highlight.enum";
import { ComparisonOperator, emptyShipHistoryFilters, ShipHistorySortField, SortDirection } from "./models";
import { toShipHistoryQueryParams } from "./shipHistoryQueryParams";

describe("Ships history query params", () => {
    it("omits blank filters", () => {
        const params = toShipHistoryQueryParams(emptyShipHistoryFilters());

        expect(qs.stringify(params)).toBe("");
    });

    it("serializes filled filters", () => {
        const filters = emptyShipHistoryFilters();
        filters.shipDays = { operator: ComparisonOperator.GREATER_OR_EQUAL, value: 10 };
        filters.playerEndCause = EndCauseEnum.ABANDONED;
        filters.wasMush = false;
        filters.triumph = { enabled: true, count: { operator: ComparisonOperator.EQUAL, value: 0 } };
        filters.highlightCounts = [
            { highlight: ShipHighlightEnum.PROJECTS, enabled: true, count: { operator: ComparisonOperator.LESS_OR_EQUAL, value: 3 } },
            { highlight: ShipHighlightEnum.MUSH, enabled: true, count: { operator: ComparisonOperator.GREATER_OR_EQUAL, value: null } },
            { highlight: ShipHighlightEnum.RESEARCHES, enabled: false, count: { operator: ComparisonOperator.GREATER_OR_EQUAL, value: 1 } }
        ];
        filters.achievedHighlights = [ShipHighlightEnum.PILGRED];
        filters.missedHighlights = [ShipHighlightEnum.TREASURE_HUNT];
        filters.sharedWithViewer = true;

        const params = toShipHistoryQueryParams(filters);

        expect(qs.parse(qs.stringify(params))).toEqual({
            shipDays: { operator: "gte", value: "10" },
            playerEndCause: "abandoned",
            wasMush: "false",
            triumph: { operator: "eq", value: "0" },
            highlightCounts: [{ highlight: "projects", operator: "lte", value: "3" }],
            achievedHighlights: ["pilgred"],
            missedHighlights: ["treasure_hunt"],
            sharedWithViewer: "true"
        });
    });

    it("serializes a sort by highlight", () => {
        const filters = emptyShipHistoryFilters();
        filters.sort = { criterion: ShipHighlightEnum.SPORES_EXTRACTED, direction: SortDirection.DESCENDING };

        expect(qs.stringify(toShipHistoryQueryParams(filters))).toBe("sortBy=spores_extracted");
    });

    it("serializes an ascending sort", () => {
        const filters = emptyShipHistoryFilters();
        filters.sort = { criterion: ShipHistorySortField.SHIP_DAYS, direction: SortDirection.ASCENDING };

        expect(qs.stringify(toShipHistoryQueryParams(filters))).toBe("sortBy=ship_days&sortDirection=asc");
    });
});
