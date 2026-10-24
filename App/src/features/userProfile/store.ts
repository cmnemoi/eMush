import { Module } from "vuex";
import { CharacterActivity, ShipHistory, ShipHistoryFilterOptions, ShipHistoryFilters, User } from "./models";

export type UserProfileState = {
    loading: boolean;
    user: User,
    shipsHistory: ShipHistory,
    shipsHistoryFilterOptions: ShipHistoryFilterOptions,
    characterActivity: CharacterActivity[],
};

export function createUserProfileModule(
    loadShipsHistory: (userId: string, page: number, itemsPerPage: number, language: string, filters: ShipHistoryFilters) => Promise<ShipHistory>,
    loadUserById: (userId: string) => Promise<User>,
    loadCharacterActivity: (userId: string, language: string) => Promise<CharacterActivity[]>,
    loadShipsHistoryFilterOptions: (userId: string) => Promise<ShipHistoryFilterOptions>
): Module<UserProfileState, UserProfileState> {
    // Used to prevent an older request overwriting a newer one if it arrives later
    let latestShipsHistoryLoad = 0;

    return {
        namespaced: true,
        state: (): UserProfileState => ({
            loading: false,
            shipsHistory: { data: [], totalItems: 0 },
            shipsHistoryFilterOptions: { shipEndCauses: [], playerEndCauses: [], highlights: [] },
            characterActivity: [],
            user: {
                id: 0,
                userId: '',
                username: '',
                likeToBeMush: null,
            }
        }),
        mutations: {
            setLoading(state: UserProfileState, loading: boolean) {
                state.loading = loading;
            },
            setShipsHistory(state: UserProfileState, shipsHistory: ShipHistory) {
                state.shipsHistory = shipsHistory;
            },
            setShipsHistoryFilterOptions(state: UserProfileState, shipsHistoryFilterOptions: ShipHistoryFilterOptions) {
                state.shipsHistoryFilterOptions = shipsHistoryFilterOptions;
            },
            setUser(state: UserProfileState, user: User) {
                state.user = user;
            },
            setCharacterActivity(state: UserProfileState, characterActivity: CharacterActivity[]) {
                state.characterActivity = characterActivity;
            }
        },
        getters: {
            loading: (state: UserProfileState): boolean => state.loading,
            shipsHistory: (state: UserProfileState): ShipHistory => state.shipsHistory,
            shipsHistoryFilterOptions: (state: UserProfileState): ShipHistoryFilterOptions => state.shipsHistoryFilterOptions,
            user: (state: UserProfileState): User => state.user,
            characterActivity: (state: UserProfileState): CharacterActivity[] => state.characterActivity
        },
        actions: {
            async loadShipsHistory({ commit }, { userId, page, itemsPerPage, language, filters }: { userId: string; page: number; itemsPerPage: number; language: string; filters: ShipHistoryFilters }) {
                const load = ++latestShipsHistoryLoad;
                commit('setLoading', true);
                try {
                    const shipsHistory = await loadShipsHistory(userId, page, itemsPerPage, language, filters);
                    if (load === latestShipsHistoryLoad) {
                        commit('setShipsHistory', shipsHistory);
                    }
                } catch (error) {
                    console.error(error);
                    throw error;
                } finally {
                    if (load === latestShipsHistoryLoad) {
                        commit('setLoading', false);
                    }
                }
            },
            async loadShipsHistoryFilterOptions({ commit }, userId: string) {
                try {
                    commit('setShipsHistoryFilterOptions', await loadShipsHistoryFilterOptions(userId));
                } catch (error) {
                    console.error(error);
                    throw error;
                }
            },
            async loadCharacterActivity({ commit }, { userId, language }: { userId: string; language: string }) {
                try {
                    const characterActivity = await loadCharacterActivity(userId, language);
                    commit('setCharacterActivity', characterActivity);
                } catch (error) {
                    console.error(error);
                    throw error;
                }
            },
            async loadUser({ commit }, userId: string) {
                try {
                    const user = await loadUserById(userId);
                    commit('setUser', user);
                } catch (error) {
                    console.error(error);
                    throw error;
                }
            }
        }
    };
}
