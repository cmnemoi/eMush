import { Module } from "vuex";
import { Achievement, Gender, Statistic, Supernovae } from "./models";
import { AchievementsGateway } from "./gateway";

export type AchievementsState = {
    statistics: Statistic[];
    achievements: Achievement[];
    selectedGender: Gender;
    supernovae: Supernovae;
};

export function createAchievementsModule(gateway: AchievementsGateway): Module<AchievementsState, AchievementsState> {
    return {
        namespaced: true,
        state: (): AchievementsState => ({
            statistics: [],
            achievements: [],
            selectedGender: 'male',
            supernovae: { gold: 0, silver: 0, bronze: 0, discovered: 0, special: 0, normal: 0 }
        }),
        mutations: {
            setStatistics(state, statistics: Statistic[]) {
                state.statistics = statistics;
            },
            setAchievements(state, achievements: Achievement[]) {
                state.achievements = achievements;
            },
            setGender(state, gender: Gender) {
                state.selectedGender = gender;
            },
            setSupernovae(state, supernovae: Supernovae) {
                state.supernovae = supernovae;
            }
        },
        getters: {
            statistics: (state): Statistic[] => state.statistics,
            topNStatistics: (state) => (n: number) => {
                return [...state.statistics].sort((a, b) => {
                    if (a.isRare !== b.isRare) {
                        return a.isRare ? -1 : 1;
                    }
                    return b.count - a.count;
                }).slice(0, n);
            },
            achievements: (state): Achievement[] => state.achievements,
            points: (state): number => state.achievements.reduce((acc, achievement) => acc + achievement.points, 0),
            selectedGender: (state): Gender => state.selectedGender,
            supernovae: (state): Supernovae => state.supernovae
        },
        actions: {
            async fetchStatistics({ commit }, { userId, language, gender }): Promise<void> {
                try {
                    const statistics = await gateway.fetchUserStatistics(userId, language, gender);
                    commit("setStatistics", statistics);
                } catch (error) {
                    console.error(error);
                    throw error;
                }
            },
            async fetchSupernovae({ commit }, { userId }): Promise<void> {
                try {
                    const supernovae = await gateway.fetchUserSupernovae(userId);
                    commit("setSupernovae", supernovae);
                } catch (error) {
                    console.error(error);
                    throw error;
                }
            },
            async fetchAchievements({ commit }, { userId, language, gender }): Promise<void> {
                try {
                    const achievements = await gateway.fetchUserAchievements(userId, language, gender);
                    commit("setAchievements", achievements);
                } catch (error) {
                    console.error(error);
                    throw error;
                }
            },
            updateGender({ commit }, gender: Gender): void {
                commit('setGender', gender);
            }
        }
    };
}
