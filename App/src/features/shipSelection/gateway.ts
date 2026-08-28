import urlJoin from "url-join";
import { FillingDaedalus, SelectableCharacter } from "./models";

const API_URL = import.meta.env.VITE_APP_API_URL ?? '';
const FILLING_DAEDALUSES_ENDPOINT = urlJoin(API_URL, "filling-daedaluses");
const AVAILABLE_CHARACTERS_ENDPOINT = urlJoin(API_URL, "daedaluses/available-characters?language={language}");

export type HttpClient = {
    get(url: string): Promise<{ data: unknown }>;
};

export type AvailableCrew = {
    daedalusId: number;
    characters: SelectableCharacter[];
};

export type GameSelectionGateway = {
    loadFillingDaedaluses(): Promise<Record<string, FillingDaedalus>>;
    loadAvailableCrew(language: string): Promise<AvailableCrew>;
};

export const createGameSelectionGateway = (http: HttpClient): GameSelectionGateway => ({
    async loadFillingDaedaluses(): Promise<Record<string, FillingDaedalus>> {
        const response = await http.get(FILLING_DAEDALUSES_ENDPOINT);

        return response.data as Record<string, FillingDaedalus>;
    },

    async loadAvailableCrew(language: string): Promise<AvailableCrew> {
        const response = await http.get(AVAILABLE_CHARACTERS_ENDPOINT.replace("{language}", language));
        const crew = response.data as { daedalus: number; characters: SelectableCharacter[] };

        return { daedalusId: crew.daedalus, characters: crew.characters };
    }
});
