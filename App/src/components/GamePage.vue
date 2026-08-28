<template>
    <div v-if="loggedIn">
        <div v-if="getUserInfo && getUserInfo.playerInfo !== null">
            <GameContent :player-id="getUserInfo.playerInfo" />
        </div>
        <div v-else>
            <GameSelection />
        </div>
    </div>
</template>

<script lang="ts">
import GameContent from "@/components/Game/GameContent.vue";
import GameSelection from "@/features/shipSelection/GameSelection.vue";
import { mapGetters } from "vuex";
import { defineComponent } from "vue";

export default defineComponent ({
    name: "GamePage",
    components: {
        GameContent,
        GameSelection
    },
    computed: {
        ...mapGetters('auth', [
            'loggedIn',
            'getUserInfo'
        ])
    }
});
</script>
