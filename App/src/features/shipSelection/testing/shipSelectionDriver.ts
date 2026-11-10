import { SelectableCharacter } from "../models";

export type ShipOnScreen = {
    ship: string;
    crewAboard: number | null;
    capacity: number | null;
    seatsLeft: number | null;
    isAboutToLeave: boolean;
    isANewShip: boolean;
};

export type StartedGame = {
    character: string;
    daedalusId: number;
};

export type ShipInPartance = {
    ship: string;
    crewAboard: number;
    capacity: number;
};

export interface ShipSelectionDriver {
    shipsInPartance(ships: ShipInPartance[]): void;
    crewAvailableOn(crew: { ship: string; characters: SelectableCharacter[] }): void;
    refuseBoardingBecause(refusal: { reason: string }): void;

    openTheSelection(): Promise<void>;
    board(boarding: { ship: string }): Promise<void>;
    goBackToTheShips(): Promise<void>;
    startTheGameAs(choice: { character: SelectableCharacter }): Promise<void>;
    startTheGameAsARandomCharacter(): Promise<void>;

    shipsOffered(): ShipOnScreen[];
    crewOffered(): string[];
    refusalShown(): string | null;
    gameStarted(): StartedGame | null;

    stop(): void;
}
