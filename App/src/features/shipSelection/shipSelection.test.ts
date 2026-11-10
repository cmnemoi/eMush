/** @vitest-environment happy-dom */

import { afterEach, beforeEach, describe, it } from "vitest";
import { SelectableCharacter } from "./models";
import { screenDriver } from "./testing/screenShipSelectionDriver";
import { theShipSelection } from "./testing/shipSelectionDsl";
import { storeDriver } from "./testing/storeShipSelectionDriver";

const andie: SelectableCharacter = {
    key: 'andie', name: 'Andie', abstract: 'FDS Genius', description: 'FDS Genius', level: 3, skills: [], traits: [], available: true
};

const chun: SelectableCharacter = {
    key: 'chun', name: 'Chun', abstract: 'Last Hope', description: 'Last Hope', level: 5, skills: [], traits: [], available: true
};

const kuanTi: SelectableCharacter = {
    key: 'kuan_ti', name: 'Kuan Ti', abstract: 'Commander', description: 'Commander', level: 4, skills: [], traits: [], available: false
};

describe.each([
    ['store', storeDriver],
    ['screen', screenDriver]
])('Choosing a ship to wake up on (%s)', (_level, driverFor) => {
    let selection: ReturnType<typeof theShipSelection>;

    beforeEach(() => { selection = theShipSelection(driverFor()); });

    afterEach(() => { selection.stop(); });

    it('offers one ship per language of the game, french first', async () => {
        selection.givenTheShipsInPartance({ ship: 'fr', crewAboard: 3, capacity: 16 });

        await selection.whenThePlayerLooksForAShip();

        selection.thenTheShipsOfferedAre({ inOrder: ['fr', 'en', 'es'] });
    });

    it('tells who is already aboard a ship in partance', async () => {
        selection.givenTheShipsInPartance({ ship: 'fr', crewAboard: 3, capacity: 16 });

        await selection.whenThePlayerLooksForAShip();

        selection.thenTheShipCarries({ ship: 'fr', crewAboard: 3, capacity: 16 });
    });

    it('counts the seats left aboard', async () => {
        selection.givenTheShipsInPartance({ ship: 'fr', crewAboard: 3, capacity: 16 });

        await selection.whenThePlayerLooksForAShip();

        selection.thenTheShipHasSeatsLeft({ ship: 'fr', seatsLeft: 13 });
    });

    it('flags the ship about to leave, and only that one', async () => {
        selection.givenTheShipsInPartance(
            { ship: 'fr', crewAboard: 14, capacity: 16 },
            { ship: 'en', crewAboard: 3, capacity: 16 }
        );

        await selection.whenThePlayerLooksForAShip();

        selection
            .thenTheShipIsAboutToLeave({ ship: 'fr' })
            .thenTheShipIsNotAboutToLeave({ ship: 'en' });
    });

    it('announces a brand new ship where nobody is waiting yet', async () => {
        selection.givenTheShipsInPartance({ ship: 'fr', crewAboard: 3, capacity: 16 });

        await selection.whenThePlayerLooksForAShip();

        selection
            .thenTheShipIsANewOne({ ship: 'es' })
            .thenTheShipIsNotANewOne({ ship: 'fr' });
    });

    it('offers the characters still free aboard the ship boarded', async () => {
        selection.givenTheCrewAvailableOn({ ship: 'fr', characters: [andie, chun] });
        await selection.givenThePlayerIsLookingAtTheShips();

        await selection.whenThePlayerBoards({ ship: 'fr' });

        selection.thenTheCrewOfferedIs({ characters: [andie, chun] });
    });

    it('brings the player back to the ships, with the crews as they now stand', async () => {
        selection.givenTheCrewAvailableOn({ ship: 'fr', characters: [andie] });
        await selection.givenThePlayerHasBoarded({ ship: 'fr' });
        selection.givenTheShipsInPartance({ ship: 'fr', crewAboard: 9, capacity: 16 });

        await selection.whenThePlayerGoesBackToTheShips();

        selection
            .thenNoCrewIsOffered()
            .thenTheShipCarries({ ship: 'fr', crewAboard: 9, capacity: 16 });
    });

    it('starts the game as the character the player picks', async () => {
        selection.givenTheCrewAvailableOn({ ship: 'fr', characters: [andie] });
        await selection.givenThePlayerHasBoarded({ ship: 'fr' });

        await selection.whenThePlayerStartsTheGameAs({ character: andie });

        selection.thenTheGameStartsAs({ character: andie });
    });

    it('does not start the game as a character already taken aboard', async () => {
        selection.givenTheCrewAvailableOn({ ship: 'fr', characters: [kuanTi] });
        await selection.givenThePlayerHasBoarded({ ship: 'fr' });

        await selection.whenThePlayerStartsTheGameAs({ character: kuanTi });

        selection.thenNoGameStarts();
    });

    it('lets the server pick a random character among those still free aboard', async () => {
        selection.givenTheCrewAvailableOn({ ship: 'fr', characters: [andie, kuanTi] });
        await selection.givenThePlayerHasBoarded({ ship: 'fr' });

        await selection.whenThePlayerStartsTheGameAsARandomCharacter();

        selection.thenTheGameStartsAsARandomCharacter();
    });

    it('explains a refused boarding and leaves the player among the ships', async () => {
        selection.givenBoardingIsRefusedBecause({ reason: 'alreadyInGame' });
        await selection.givenThePlayerIsLookingAtTheShips();

        await selection.whenThePlayerBoards({ ship: 'fr' });

        selection
            .thenTheRefusalIsExplained({ reason: 'alreadyInGame' })
            .thenTheShipsAreOfferedAgain();
    });
});
