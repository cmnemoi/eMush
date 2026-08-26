<template>
    <div class="box-container" v-if="deadPlayerInfo">
        <div class="flex-row top-row">
            <PurgatorySummary :player="player" :dead-player-info="deadPlayerInfo"/>
            <CommsPanel :calendar="player.daedalus.calendar"/>
        </div>
        <PurgatoryCrew :players="deadPlayerInfo.players" :liked-players="likedPlayers" @toggle-like="toggleLike"/>

        <div class="epitaph-wrapper">
            <div class="epitaph-form">
                <textarea
                    id="epitaph"
                    v-model="epitaph"
                    :placeholder="$t('deathpage.epitaphPlaceholder')"
                />
                <p :class="{ limit: epitaph.length > maxChar }" class="char-count">
                    {{ (maxChar - epitaph.length) }} char.
                </p>
            </div>
        </div>

        <p><em>{{ $t('deathpage.notyet') }}</em></p>
        <button
            class="validate"
            :disabled="epitaph.length > maxChar"
            @click="endGame">
            {{ $t('deathpage.endgame') }}
        </button>
    </div>
</template>

<script setup lang="ts">
import {computed, onBeforeMount, ref} from "vue";
import {useStore} from "vuex";
import {useI18n} from "vue-i18n";
import {useHead} from "@unhead/vue";
import {Player} from "@/entities/Player";
import PlayerService from "@/services/player.service";
import PurgatorySummary from "@/components/Purgatory/PurgatorySummary.vue";
import PurgatoryCrew from "@/components/Purgatory/PurgatoryCrew.vue";
import CommsPanel from "@/components/Game/Communications/CommsPanel.vue";
import {DeadPlayerInfo} from "@/entities/DeadPlayerInfo";

const props = defineProps<{ player: Player }>();

const store = useStore();
const {t} = useI18n();

const deadPlayerInfo = ref<DeadPlayerInfo | null>(null);
const maxChar = ref(512);
const epitaph = ref('');
const likedPlayers = ref<number[]>([]);

const notificationsCount = computed(() => store.getters['notifications/notificationsCount']);

useHead({
    title: computed(() => deadPlayerInfo.value?.hasGoodEndCause(deadPlayerInfo.value.isMush) ? t('title.endOfAdventure', {count: notificationsCount.value}) : t('title.youAreDead', {count: notificationsCount.value}))
});

function toggleLike(playerId: number): void {
    if (!playerId) return;
    if (likedPlayers.value.includes(playerId)) {
        likedPlayers.value = likedPlayers.value.filter((player: number) => player != playerId);
    } else {
        likedPlayers.value.push(playerId);
    }
}

function endGame(): void {
    if (epitaph.value.length > maxChar.value) {
        return;
    }
    PlayerService.sendEndGameRequest(props.player, epitaph.value, likedPlayers.value);
}

onBeforeMount(() => {
    PlayerService.loadDeadPlayerInfo(props.player.id).then((res: DeadPlayerInfo | null) => {
        deadPlayerInfo.value = res;
    });
});
</script>

<style lang="scss" scoped>
.top-row {
    @media screen and (max-width: $breakpoint-desktop-m) {
        flex-direction: column;
    }
}

.epitaph-wrapper {
    position: relative;
    display: block;
    margin-top: 1em;
    width: 100%;

    .epitaph-form {
        position: relative;
        width: 100%;
        border: 1px solid #5f67bf;
        background-color: rgba(31, 39, 104, .5);
        box-shadow: 0 8px 6px -6px rgba(23, 68, 142, .6);
        margin-top: 1em;

        #epitaph {
            padding: 1em .8em;
            color: white;
            font-size: 1.1em;
            line-height: 1.15;
            font-style: italic;
            border: none;
            background: none;
            resize: vertical;
        }

        /* do not group these rules */
        #epitaph::-webkit-input-placeholder {
            color: rgba(255, 255, 255, .8);
        }

        #epitaph:-moz-placeholder {
            /* FF 4-18 */
            color: rgba(255, 255, 255, .8);
            opacity: 1;
        }

        #epitaph::-moz-placeholder {
            /* FF 19+ */
            color: rgba(255, 255, 255, .8);
            opacity: 1;
        }

        #epitaph:-ms-input-placeholder {
            /* IE 10+ */
            color: rgba(255, 255, 255, .8);
        }

        #epitaph::-ms-input-placeholder {
            /* Microsoft Edge */
            color: rgba(255, 255, 255, .8);
        }

        #epitaph::placeholder {
            /* modern browser */
            color: rgba(255, 255, 255, .8);
        }

        .char-count {
            position: absolute;
            top: -0.9em;
            right: 1.2em;
            margin: 0;
            padding: .2em .6em;
            font-size: .95em;
            font-style: italic;
            font-weight: bold;
            letter-spacing: .05em;
            text-shadow: 0 0 4px #092f6d;
            border-radius: 4px;
            background-color: #5f67bf;

            transition: all .2s;

            &.limit {
                background-color: #ff4e64;
            }
        }
    }
}

.validate {
    @include button-style();

    & {
        margin: .5em auto;
        padding: .2em 1em .4em;
    }
}
</style>



