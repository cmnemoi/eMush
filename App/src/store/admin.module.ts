import AdminService from "@/services/admin.service";
import { ActionTree, GetterTree, MutationTree } from "vuex";
import { AxiosResponse } from "axios";

interface AdminState {
    gameInMaintenance: boolean;
    antiSpamActivated: boolean;
    isLoading: boolean;
}

const state: AdminState = {
    gameInMaintenance: false,
    antiSpamActivated: false,
    isLoading: false
};

const getters: GetterTree<AdminState, AdminState> = {
    gameInMaintenance: (state): boolean => {
        return state.gameInMaintenance;
    },
    antiSpamActivated: (state): boolean => {
        return state.antiSpamActivated;
    },
    isLoading: (state): boolean => {
        return state.isLoading;
    }
};

const actions: ActionTree<AdminState, AdminState> = {
    displayLoading({ commit }): void {
        commit('setLoading', true);
    },
    endLoading({ commit }): void {
        commit('setLoading', false);
    },
    async loadGameMaintenanceStatus({ commit }): Promise<boolean> {
        try {
            const gameInMaintenance: boolean = await AdminService.getMaintenanceStatus().then((response: AxiosResponse<{ gameInMaintenance: boolean }>) => {
                return response.data?.gameInMaintenance;
            });
            commit('setMaintenanceStatus', gameInMaintenance);
            return true;
        } catch (e) {
            console.error(e);
            return false;
        }
    },

    async loadGameAntiSpamStatus({ commit }): Promise<boolean> {
        try {
            const antispam: boolean = await AdminService.getAntiSpamStatus().then((response: AxiosResponse<{ isAntisSpamActivated: boolean }>) => {
                return response.data?.isAntisSpamActivated;
            });
            commit('setAntiSpamStatus', antispam);
            return true;
        } catch (e) {
            console.error(e);
            return false;
        }
    }
};

const mutations: MutationTree<AdminState> = {
    setMaintenanceStatus(state, status: boolean): void {
        state.gameInMaintenance = status;
    },
    setAntiSpamStatus(state, status: boolean): void {
        state.antiSpamActivated = status;
    },
    setLoading(state, newValue: boolean): void {
        state.isLoading = newValue;
    }
};

export const admin = {
    namespaced: true,
    state,
    getters,
    actions,
    mutations
};
