import { GameLocales, gameLocales } from "@/i18n";

export type FillingDaedalus = {
    currentPlayers: number;
    maxPlayers: number;
};

export type Ship = {
    language: string;
    name: string;
    flag: string;
    currentPlayers: number | null;
    maxPlayers: number | null;
};

export type SelectableSkill = {
    key: string;
    name: string;
    description: string;
};

export type SelectableCharacter = {
    key: string;
    name: string;
    abstract: string;
    description: string;
    level: number;
    skills: SelectableSkill[];
    traits: SelectableSkill[];
    available: boolean;
};

/** Character key asking the server to pick one of the characters still available aboard. */
export const RANDOM_CHARACTER_KEY = 'random';

/**
 * A stand-in for any character still available aboard, chosen by the server when the game starts.
 * Always offered: the server refuses the game if nobody is left by then.
 */
export const RANDOM_CHARACTER: SelectableCharacter = {
    key: RANDOM_CHARACTER_KEY,
    name: '',
    abstract: '',
    description: '',
    level: 0,
    skills: [],
    traits: [],
    available: true
};

/** Whether the character stands for a random one rather than a given crewmate. */
export function isRandomCharacter(character: SelectableCharacter): boolean {
    return character.key === RANDOM_CHARACTER_KEY;
}

const SHIPS_ORDER = [GameLocales.FR, GameLocales.EN, GameLocales.ES];

export const isInPartance = (ship: Ship): boolean => ship.maxPlayers !== null;

export const freeSeats = (ship: Ship): number => (ship.maxPlayers ?? 0) - (ship.currentPlayers ?? 0);

const ALMOST_FULL_SEATS = 3;

export const isAlmostFull = (ship: Ship): boolean => isInPartance(ship) && freeSeats(ship) <= ALMOST_FULL_SEATS;

export const shipsInPartance = (fillingDaedaluses: Record<string, FillingDaedalus>): Ship[] => {
    return SHIPS_ORDER.map((language) => {
        const daedalus = fillingDaedaluses[language];

        return {
            language,
            name: gameLocales[language].caption,
            flag: gameLocales[language].icon,
            currentPlayers: daedalus?.currentPlayers ?? null,
            maxPlayers: daedalus?.maxPlayers ?? null
        };
    });
};
