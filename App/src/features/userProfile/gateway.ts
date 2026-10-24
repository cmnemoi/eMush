import ApiService from "@/services/api.service";
import qs from "qs";
import urlJoin from "url-join";
import { CharacterActivity, ShipHistory, ShipHistoryFilterOptions, ShipHistoryFilters } from "./models";
import { toShipHistoryQueryParams } from "./shipHistoryQueryParams";

const API_URL = import.meta.env.VITE_APP_API_URL;
const SHIPS_HISTORY_ENDPOINT = urlJoin(API_URL, "players/ships-history");
const SHIPS_HISTORY_FILTER_OPTIONS_ENDPOINT = urlJoin(API_URL, "players/ships-history/filter-options");
const CHARACTER_ACTIVITY_ENDPOINT = urlJoin(API_URL, "players/character-activity?userId={userId}&language={language}");

export const gateway = {
    loadShipsHistory: async (userId: string, page: number, itemsPerPage: number, language: string, filters: ShipHistoryFilters): Promise<ShipHistory> => {
        const queryString = qs.stringify({
            userId,
            page,
            itemsPerPage,
            language,
            ...toShipHistoryQueryParams(filters)
        });
        const response = await ApiService.get(`${SHIPS_HISTORY_ENDPOINT}?${queryString}`);

        return response.data;
    },
    loadShipsHistoryFilterOptions: async (userId: string): Promise<ShipHistoryFilterOptions> => {
        const response = await ApiService.get(`${SHIPS_HISTORY_FILTER_OPTIONS_ENDPOINT}?${qs.stringify({ userId })}`);

        return response.data;
    },
    loadCharacterActivity: async (userId: string, language: string): Promise<CharacterActivity[]> => {
        const response = await ApiService.get(
            CHARACTER_ACTIVITY_ENDPOINT
                .replace("{userId}", userId)
                .replace("{language}", language)
        );

        return response.data;
    }
};
