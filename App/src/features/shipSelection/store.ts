import { Module } from "vuex";
import { GameSelectionGateway } from "./gateway";
import { SelectableCharacter, Ship, shipsInPartance } from "./models";

export type GameSelectionState = {
    ships: Ship[];
    boardedShip: string | null;
    daedalusId: number | null;
    characters: SelectableCharacter[];
    error: string | null;
    loading: boolean;
};

export type GameSelectionDependencies = {
    gateway: GameSelectionGateway;
    selectCharacter: (userId: number, daedalusId: number, character: string) => Promise<void>;
};

const refusalReason = (error: unknown): string => {
    return (error as { response?: { data?: { detail?: string } } })?.response?.data?.detail ?? 'unknown';
};

export function createGameSelectionModule({ gateway, selectCharacter }: GameSelectionDependencies): Module<GameSelectionState, unknown> {
    return {
        namespaced: true,
        state: (): GameSelectionState => ({
            ships: [],
            boardedShip: null,
            daedalusId: null,
            characters: [],
            error: null,
            loading: false
        }),
        mutations: {
            setShips(state: GameSelectionState, ships: Ship[]) {
                state.ships = ships;
            },
            setCrew(state: GameSelectionState, { daedalusId, characters }: { daedalusId: number; characters: SelectableCharacter[] }) {
                state.daedalusId = daedalusId;
                state.characters = characters;
            },
            setBoardedShip(state: GameSelectionState, language: string | null) {
                state.boardedShip = language;
            },
            setError(state: GameSelectionState, error: string | null) {
                state.error = error;
            },
            setLoading(state: GameSelectionState, loading: boolean) {
                state.loading = loading;
            },
            leaveShip(state: GameSelectionState) {
                state.boardedShip = null;
                state.daedalusId = null;
                state.characters = [];
            }
        },
        getters: {
            ships: (state: GameSelectionState): Ship[] => state.ships,
            boardedShip: (state: GameSelectionState): string | null => state.boardedShip,
            characters: (state: GameSelectionState): SelectableCharacter[] => state.characters,
            error: (state: GameSelectionState): string | null => state.error,
            loading: (state: GameSelectionState): boolean => state.loading
        },
        actions: {
            async loadShips({ commit }) {
                commit('setLoading', true);
                try {
                    commit('setShips', shipsInPartance(await gateway.loadFillingDaedaluses()));
                } catch (error) {
                    commit('setError', refusalReason(error));
                } finally {
                    commit('setLoading', false);
                }
            },

            async boardShip({ commit }, language: string) {
                commit('setLoading', true);
                commit('setError', null);
                try {
                    commit('setCrew', await gateway.loadAvailableCrew(language));
                    commit('setBoardedShip', language);
                } catch (error) {
                    commit('setError', refusalReason(error));
                } finally {
                    commit('setLoading', false);
                }
            },

            async backToShips({ commit, dispatch }) {
                commit('leaveShip');
                commit('setError', null);
                await dispatch('loadShips');
            },

            async startGame({ commit, state }, { userId, character }: { userId: number; character: SelectableCharacter }) {
                if (!character.available) {
                    return;
                }

                commit('setLoading', true);
                try {
                    await selectCharacter(userId, Number(state.daedalusId), character.key);
                } catch (error) {
                    commit('setError', refusalReason(error));
                } finally {
                    commit('setLoading', false);
                }
            }
        }
    };
}
