import { Player } from "@/entities/Player";
import PlayerService from "@/services/player.service";
import { ActionTree, GetterTree, MutationTree } from "vuex";
import store from ".";

type BasicPopUp = {
    title?: string;
    description?: string;
    isOpen: boolean;
}

type PlayerNotificationPopUp = {
    title?: string;
    subTitle?: string;
    description: string;
    image: string;
    isOpen: boolean;
}

interface PopupModuleState {
    newRulesPopUp: BasicPopUp;
    skillSelectionPopUp: BasicPopUp;
    learnSkillPopUp: BasicPopUp;
    playerNotificationPopUp: PlayerNotificationPopUp;
    userMenu: BasicPopUp;
}

const state: PopupModuleState = {
    newRulesPopUp: {
        isOpen: false
    },
    skillSelectionPopUp: {
        isOpen: false
    },
    learnSkillPopUp: {
        isOpen: false
    },
    playerNotificationPopUp: {
        title: '',
        subTitle: '',
        description: '',
        image: '',
        isOpen: false
    },
    userMenu: {
        isOpen: false
    }
};

const getters: GetterTree<PopupModuleState, PopupModuleState> = {
    newRulesPopUp: (state): BasicPopUp => {
        return state.newRulesPopUp;
    },
    skillSelectionPopUp: (state): BasicPopUp => {
        return state.skillSelectionPopUp;
    },
    learnSkillPopUp: (state): BasicPopUp => {
        return state.learnSkillPopUp;
    },
    playerNotificationPopUp: (state): PlayerNotificationPopUp => {
        return state.playerNotificationPopUp;
    },
    userMenu: (state): BasicPopUp => {
        return state.userMenu;
    }
};

const mutations: MutationTree<PopupModuleState> = {
    openNewRulesPopUp(state) {
        state.newRulesPopUp.isOpen = true;
    },
    closeNewRulesPopUp(state) {
        state.newRulesPopUp.isOpen = false;
    },
    openSkillSelectionPopUp(state) {
        state.skillSelectionPopUp.isOpen = true;
    },
    closeSkillSelectionPopUp(state) {
        state.skillSelectionPopUp.isOpen = false;
    },
    openLearnSkillPopUp(state) {
        state.learnSkillPopUp.isOpen = true;
    },
    closeLearnSkillPopUp(state) {
        state.learnSkillPopUp.isOpen = false;
    },
    openPlayerNotificationPopUp(state, player: Player) {
        const notification = player?.notification;
        if (!notification) {
            return;
        }
        state.playerNotificationPopUp.title = notification.title;
        state.playerNotificationPopUp.subTitle = notification.subTitle;
        state.playerNotificationPopUp.description = notification.description;
        state.playerNotificationPopUp.image = notification.image;
        state.playerNotificationPopUp.isOpen = true;
    },
    closePlayerNotificationPopUp(state) {
        state.playerNotificationPopUp.isOpen = false;
    },
    openUserMenu(state) {
        state.userMenu.isOpen = true;
    },
    closeUserMenu(state) {
        state.userMenu.isOpen = false;
    }
};

const actions: ActionTree<PopupModuleState, PopupModuleState> = {
    openNewRulesPopUp({ commit }) {
        commit('openNewRulesPopUp');
    },
    closeNewRulesPopUp({ commit }) {
        commit('closeNewRulesPopUp');
    },
    openSkillSelectionPopUp({ commit }) {
        commit('openSkillSelectionPopUp');
    },
    closeSkillSelectionPopUp({ commit }) {
        commit('closeSkillSelectionPopUp');
    },
    openLearnSkillPopUp({ commit }) {
        commit('openLearnSkillPopUp');
    },
    closeLearnSkillPopUp({ commit }) {
        commit('closeLearnSkillPopUp');
    },
    async openPlayerNotificationPopUp({ commit }, { player }) {
        if (!player.notification) {
            return;
        }

        if (player.notification.canBeSkipped && store.getters['settings/lessPopups']) {
            await PlayerService.deleteNotification(player);
            return;
        }

        commit('openPlayerNotificationPopUp', player);
    },
    closePlayerNotificationPopUp({ commit }) {
        commit('closePlayerNotificationPopUp');
    },
    openUserMenu({ commit, dispatch }) {
        commit('openUserMenu');
        dispatch('notifications/markUserMenuAsOpened', null, { root: true });
    },
    closeUserMenu({ commit }) {
        commit('closeUserMenu');
    }
};

export const popup = {
    namespaced: true,
    state,
    getters,
    actions,
    mutations
};
