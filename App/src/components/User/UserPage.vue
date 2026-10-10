<template>
    <div class="box-container">
        <h1>{{ $t('userProfile.pageTitle', { user: user.username }) }}</h1>

        <div class="stats-wrapper">
            <UserAchievements />
            <CharacterActivity />
        </div>

        <ShipHistory  />

        <div class="settings">
            <div v-if="user.likeToBeMush != undefined">
                <Tippy
                    class="action-button"
                    tag="button"
                    @click="switchILikeToBeMush()">
                    <text v-if="user.likeToBeMush == true">{{$t('userProfile.iLikeToBeMushActivated')}}</text>
                    <text v-else>{{$t('userProfile.iLikeToBeMushDeactivated')}}</text>
                    <template #content>
                        <h1>{{ $t('userProfile.iLikeToBeMushButtonName') }}</h1>
                        <p v-html="formatText($t('userProfile.iLikeToBeMushButtonDescription'))" />
                    </template>
                </Tippy>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import UserAchievements from "@/components/User/UserAchievements.vue";
import { User } from "@/features/userProfile/models";
import ShipHistory from "@/components/User/ShipHistory.vue";
import CharacterActivity from "@/components/User/CharacterActivity.vue";
import { computed, onBeforeMount, watch } from "vue";
import { useRoute } from "vue-router";
import { useStore } from "vuex";
import UserService from "@/services/user.service";
import { formatText } from "@/utils/formatText";

const route = useRoute();
const store = useStore();

const user = computed((): User => store.getters['userProfile/user']);

onBeforeMount(async () => await store.dispatch('userProfile/loadUser', route.params.userId as string));
watch(route, async () => await store.dispatch('userProfile/loadUser', route.params.userId as string));

const switchILikeToBeMush = async () => {
    await UserService.switchILikeToBeMush();
    await store.dispatch('userProfile/loadUser', route.params.userId as string);
    }
</script>

<style lang="scss" scoped>
.stats-wrapper {
    display: flex;
    flex-direction: row;
    flex-wrap: wrap;
    justify-content: center;
    gap: 20px;
}

// Same width as the ship history panel, so the button never gets wider.
.settings {
    width: 100%;
    max-width: 920px;
    align-self: center;
    margin-top: 1em;
}
</style>
