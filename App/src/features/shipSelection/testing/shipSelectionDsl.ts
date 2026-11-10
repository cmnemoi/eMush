import { expect } from "vitest";
import { RANDOM_CHARACTER_KEY, SelectableCharacter } from "../models";
import { ShipInPartance, ShipOnScreen, ShipSelectionDriver } from "./shipSelectionDriver";

export function theShipSelection(driver: ShipSelectionDriver) {
    const shipOffered = (ship: string): ShipOnScreen | undefined => {
        return driver.shipsOffered().find((offered) => offered.ship === ship);
    };

    const dsl = {
        givenTheShipsInPartance(...ships: ShipInPartance[]) {
            driver.shipsInPartance(ships);

            return dsl;
        },

        givenNoShipIsInPartance() {
            driver.shipsInPartance([]);

            return dsl;
        },

        givenTheCrewAvailableOn(crew: { ship: string; characters: SelectableCharacter[] }) {
            driver.crewAvailableOn(crew);

            return dsl;
        },

        givenBoardingIsRefusedBecause(refusal: { reason: string }) {
            driver.refuseBoardingBecause(refusal);

            return dsl;
        },

        async givenThePlayerIsLookingAtTheShips() {
            await driver.openTheSelection();

            return dsl;
        },

        async givenThePlayerHasBoarded(boarding: { ship: string }) {
            await driver.openTheSelection();
            await driver.board(boarding);

            return dsl;
        },

        async whenThePlayerLooksForAShip() {
            await driver.openTheSelection();

            return dsl;
        },

        async whenThePlayerBoards(boarding: { ship: string }) {
            await driver.board(boarding);

            return dsl;
        },

        async whenThePlayerGoesBackToTheShips() {
            await driver.goBackToTheShips();

            return dsl;
        },

        async whenThePlayerStartsTheGameAs(choice: { character: SelectableCharacter }) {
            await driver.startTheGameAs(choice);

            return dsl;
        },

        async whenThePlayerStartsTheGameAsARandomCharacter() {
            await driver.startTheGameAsARandomCharacter();

            return dsl;
        },

        thenTheShipsOfferedAre(offer: { inOrder: string[] }) {
            expect(driver.shipsOffered().map((offered) => offered.ship), 'the ships offered, in order')
                .toEqual(offer.inOrder);

            return dsl;
        },

        thenTheShipCarries(crew: { ship: string; crewAboard: number; capacity: number }) {
            expect(
                [shipOffered(crew.ship)?.crewAboard, shipOffered(crew.ship)?.capacity],
                `the crew shown aboard the ${crew.ship} ship`
            ).toEqual([crew.crewAboard, crew.capacity]);

            return dsl;
        },

        thenTheShipHasSeatsLeft(seats: { ship: string; seatsLeft: number }) {
            expect(shipOffered(seats.ship)?.seatsLeft, `the seats left on the ${seats.ship} ship`)
                .toBe(seats.seatsLeft);

            return dsl;
        },

        thenTheShipIsAboutToLeave(departure: { ship: string }) {
            expect(
                shipOffered(departure.ship)?.isAboutToLeave,
                `whether the ${departure.ship} ship is about to leave`
            ).toBe(true);

            return dsl;
        },

        thenTheShipIsNotAboutToLeave(departure: { ship: string }) {
            expect(
                shipOffered(departure.ship)?.isAboutToLeave,
                `whether the ${departure.ship} ship is about to leave`
            ).toBe(false);

            return dsl;
        },

        thenTheShipIsANewOne(newcomer: { ship: string }) {
            expect(shipOffered(newcomer.ship)?.isANewShip, `whether the ${newcomer.ship} ship is a new one`)
                .toBe(true);

            return dsl;
        },

        thenTheShipIsNotANewOne(newcomer: { ship: string }) {
            expect(shipOffered(newcomer.ship)?.isANewShip, `whether the ${newcomer.ship} ship is a new one`)
                .toBe(false);

            return dsl;
        },

        thenTheCrewOfferedIs(crew: { characters: SelectableCharacter[] }) {
            expect(driver.crewOffered(), 'the characters offered to the player')
                .toEqual(crew.characters.map((character) => character.key));

            return dsl;
        },

        thenNoCrewIsOffered() {
            expect(driver.crewOffered(), 'the characters offered to the player').toEqual([]);

            return dsl;
        },

        thenTheShipsAreOfferedAgain() {
            expect(driver.shipsOffered().length, 'the ships offered to the player').toBeGreaterThan(0);

            return dsl;
        },

        thenTheGameStartsAs(choice: { character: SelectableCharacter }) {
            expect(driver.gameStarted()?.character, 'the character the game started with')
                .toBe(choice.character.key);

            return dsl;
        },

        thenTheGameStartsAsARandomCharacter() {
            expect(driver.gameStarted()?.character, 'the character the game started with')
                .toBe(RANDOM_CHARACTER_KEY);

            return dsl;
        },

        thenNoGameStarts() {
            expect(driver.gameStarted(), 'the game started').toBeNull();

            return dsl;
        },

        thenTheRefusalIsExplained(refusal: { reason: string }) {
            expect(driver.refusalShown(), 'the reason shown to the player').toBe(refusal.reason);

            return dsl;
        },

        stop: () => driver.stop()
    };

    return dsl;
}
