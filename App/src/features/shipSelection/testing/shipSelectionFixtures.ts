import { SelectableCharacter } from "../models";
import { ShipInPartance } from "./shipSelectionDriver";
import { StubHttpClient } from "./stubHttpClient";

export const A_PLAYER = 42;

const A_DAEDALUS = 1;

const SHIPS_IN_PARTANCE = 'filling-daedaluses';

const boardingOn = (ship: string) => `available-characters?language=${ship}`;

export function theBackendServing(http: StubHttpClient) {
    http.answersTo({ url: SHIPS_IN_PARTANCE, data: {} });
    http.answersTo({ url: boardingOn(''), data: { daedalus: A_DAEDALUS, characters: [] } });

    return {
        shipsInPartance(ships: ShipInPartance[]) {
            http.answersTo({
                url: SHIPS_IN_PARTANCE,
                data: Object.fromEntries(
                    ships.map(({ ship, crewAboard, capacity }) => [
                        ship,
                        { currentPlayers: crewAboard, maxPlayers: capacity }
                    ])
                )
            });
        },

        crewAvailableOn({ ship, characters }: { ship: string; characters: SelectableCharacter[] }) {
            http.answersTo({ url: boardingOn(ship), data: { daedalus: A_DAEDALUS, characters } });
        },

        refuseBoardingBecause({ reason }: { reason: string }) {
            http.failsOn({ url: boardingOn(''), failure: { response: { data: { detail: reason } } } });
        }
    };
}
