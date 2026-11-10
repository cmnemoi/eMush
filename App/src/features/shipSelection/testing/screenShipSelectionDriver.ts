import { flushPromises, mount, VueWrapper } from "@vue/test-utils";
import { createI18n } from "vue-i18n";
import { createStore, Store } from "vuex";
import { messages } from "@/i18n";
import { createGameSelectionGateway } from "../gateway";
import GameSelection from "../GameSelection.vue";
import { SelectableCharacter } from "../models";
import { createGameSelectionModule, GameSelectionState } from "../store";
import { ShipOnScreen, ShipSelectionDriver, StartedGame } from "./shipSelectionDriver";
import { A_PLAYER, theBackendServing } from "./shipSelectionFixtures";
import { StubHttpClient } from "./stubHttpClient";

const CREW_ABOARD = /(\d+)\/(\d+)/;
const SEATS_LEFT = /(\d+)/;
const REFUSALS: Record<string, unknown> = messages.fr.errors;

const refusalExplainedBy = (explanation: string): string => {
    const reason = Object.keys(REFUSALS).find((key) => REFUSALS[key] === explanation);

    return reason ?? explanation.replace(/^errors\./, '');
};

export function screenDriver(): ShipSelectionDriver {
    const http = new StubHttpClient();
    const backend = theBackendServing(http);
    const gateway = createGameSelectionGateway(http);
    let gameStarted: StartedGame | null = null;
    let screen: VueWrapper | null = null;

    const store: Store<{ gameSelection: GameSelectionState }> = createStore({
        getters: { 'auth/getUserInfo': () => ({ userId: A_PLAYER }) },
        modules: {
            gameSelection: createGameSelectionModule({
                gateway,
                selectCharacter: async (_userId: number, daedalusId: number, character: string) => {
                    gameStarted = { character, daedalusId };
                }
            })
        }
    });

    const shown = (): VueWrapper => screen ?? (screen = mount(GameSelection, {
        global: {
            plugins: [createI18n({ messages, locale: 'fr', fallbackLocale: 'en' }), store],
            stubs: { RouterLink: true, Tippy: true, GoToCharacterBiographyButton: true }
        }
    }));

    const settle = async (): Promise<void> => {
        await flushPromises();
    };

    const readShip = (row: ReturnType<VueWrapper['get']>): ShipOnScreen => {
        const crew = row.find('.crew .count');
        const seats = row.get('.seats-left');
        const isANewShip = seats.classes().includes('new-ship');
        const aboard = crew.exists() ? CREW_ABOARD.exec(crew.text()) : null;
        const left = isANewShip ? null : SEATS_LEFT.exec(seats.text());

        return {
            ship: row.attributes('data-testid')!.replace('ship-', ''),
            crewAboard: aboard ? Number(aboard[1]) : null,
            capacity: aboard ? Number(aboard[2]) : null,
            seatsLeft: left ? Number(left[1]) : null,
            isAboutToLeave: seats.classes().includes('urgent'),
            isANewShip
        };
    };

    return {
        shipsInPartance: backend.shipsInPartance,

        crewAvailableOn: backend.crewAvailableOn,

        refuseBoardingBecause: backend.refuseBoardingBecause,

        async openTheSelection() {
            shown();
            await settle();
        },

        async board({ ship }: { ship: string }) {
            await shown().get(`[data-testid="ship-${ship}"]`).trigger('click');
            await settle();
        },

        async goBackToTheShips() {
            await shown().get('.back').trigger('click');
            await settle();
        },

        async startTheGameAs({ character }: { character: SelectableCharacter }) {
            await shown().get(`[data-testid="character-${character.key}"]`).trigger('click');
            await settle();
            await shown().get('[data-testid="start-game"]').trigger('click');
            await settle();
        },

        async startTheGameAsARandomCharacter() {
            await shown().get('[data-testid="random-character"]').trigger('click');
            await settle();
            await shown().get('[data-testid="start-game"]').trigger('click');
            await settle();
        },

        shipsOffered: () => shown().findAll('[data-testid^="ship-"]').map(readShip),

        crewOffered: () => shown()
            .findAll('[data-testid^="character-"]')
            .map((card) => card.attributes('data-testid')!.replace('character-', '')),

        refusalShown: () => {
            const failure = shown().find('.error');

            return failure.exists() ? refusalExplainedBy(failure.text()) : null;
        },

        gameStarted: () => gameStarted,

        stop: () => { screen?.unmount(); }
    };
}
