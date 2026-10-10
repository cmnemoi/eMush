import { Module } from "vuex";
import { CharacterActivity, ShipHistory, User } from "./models";

export type UserProfileState = {
    loading: boolean;
    user: User,
    shipsHistory: ShipHistory,
    characterActivity: CharacterActivity[],
};

export function createUserProfileModule(
    loadShipsHistory: (userId: string, page: number, itemsPerPage: number, language: string) => Promise<ShipHistory>,
    loadUserById: (userId: string) => Promise<User>,
    loadCharacterActivity: (userId: string, language: string) => Promise<CharacterActivity[]>
): Module<UserProfileState, UserProfileState> {
    return {
        namespaced: true,
        state: (): UserProfileState => ({
            loading: false,
            shipsHistory: { data: [], totalItems: 0 },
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
            user: (state: UserProfileState): User => state.user,
            characterActivity: (state: UserProfileState): CharacterActivity[] => state.characterActivity
        },
        actions: {
            async loadShipsHistory({ commit }, { userId, page, itemsPerPage, language }: { userId: number; page: number; itemsPerPage: number; language: string }) {
                commit('setLoading', true);
                try {
                    const shipsHistory = await loadShipsHistory(userId, page, itemsPerPage, language);
                    commit('setShipsHistory', shipsHistory);
                } catch (error) {
                    console.error(error);
                    throw error;
                } finally {
                    commit('setLoading', false);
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
