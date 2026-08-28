import { describe, expect, it } from "vitest";
import { createGameSelectionGateway } from "./gateway";
import { SelectableCharacter } from "./models";
import { StubHttpClient } from "./testing/stubHttpClient";

const andie: SelectableCharacter = {
    key: 'andie', name: 'Andie', abstract: 'FDS Genius', description: 'FDS Genius', level: 3, skills: [], traits: []
};

describe('The ship selection gateway', () => {
    it('reports the daedaluses filling up, by language', async () => {
        const http = new StubHttpClient().answersTo({
            url: 'filling-daedaluses',
            data: { fr: { currentPlayers: 3, maxPlayers: 16 } }
        });

        const filling = await createGameSelectionGateway(http).loadFillingDaedaluses();

        expect(http.askedUrls[0]).toContain('filling-daedaluses');
        expect(filling).toEqual({ fr: { currentPlayers: 3, maxPlayers: 16 } });
    });

    it('asks for the crew still available in the language of the boarded ship', async () => {
        const http = new StubHttpClient().answersTo({
            url: 'available-characters',
            data: { daedalus: 7, characters: [andie] }
        });

        const crew = await createGameSelectionGateway(http).loadAvailableCrew('es');

        expect(http.askedUrls[0]).toContain('daedaluses/available-characters?language=es');
        expect(crew).toEqual({ daedalusId: 7, characters: [andie] });
    });
});
