import { createStore, Store } from "vuex";
import { createGameSelectionGateway } from "../gateway";
import { createGameSelectionModule, GameSelectionState } from "../store";
import { freeSeats, isAlmostFull, isInPartance, RANDOM_CHARACTER, SelectableCharacter, Ship } from "../models";
import { ShipOnScreen, ShipSelectionDriver, StartedGame } from "./shipSelectionDriver";
import { A_PLAYER, theBackendServing } from "./shipSelectionFixtures";
import { StubHttpClient } from "./stubHttpClient";

export function asShipOnScreen(ship: Ship): ShipOnScreen {
    return {
        ship: ship.language,
        crewAboard: ship.currentPlayers,
        capacity: ship.maxPlayers,
        seatsLeft: isInPartance(ship) ? freeSeats(ship) : null,
        isAboutToLeave: isAlmostFull(ship),
        isANewShip: !isInPartance(ship)
    };
}

export function storeDriver(): ShipSelectionDriver {
    const http = new StubHttpClient();
    const backend = theBackendServing(http);
    const gateway = createGameSelectionGateway(http);
    let gameStarted: StartedGame | null = null;

    const store: Store<{ gameSelection: GameSelectionState }> = createStore({
        modules: {
            gameSelection: createGameSelectionModule({
                gateway,
                selectCharacter: async (_userId: number, daedalusId: number, character: string) => {
                    gameStarted = { character, daedalusId };
                }
            })
        }
    });

    return {
        shipsInPartance: backend.shipsInPartance,

        crewAvailableOn: backend.crewAvailableOn,

        refuseBoardingBecause: backend.refuseBoardingBecause,

        openTheSelection: () => store.dispatch('gameSelection/loadShips'),

        board: ({ ship }) => store.dispatch('gameSelection/boardShip', ship),

        goBackToTheShips: () => store.dispatch('gameSelection/backToShips'),

        startTheGameAs: ({ character }) => store.dispatch('gameSelection/startGame', {
            userId: A_PLAYER,
            character
        }),

        startTheGameAsARandomCharacter: () => store.dispatch('gameSelection/startGame', {
            userId: A_PLAYER,
            character: RANDOM_CHARACTER
        }),

        shipsOffered: () => store.getters['gameSelection/ships'].map(asShipOnScreen),

        crewOffered: () => store.getters['gameSelection/boardedShip']
            ? store.getters['gameSelection/characters'].map((character: SelectableCharacter) => character.key)
            : [],

        refusalShown: () => store.getters['gameSelection/error'],

        gameStarted: () => gameStarted,

        stop: () => undefined
    };
}
