<template>
    <div class="summary-wrapper">
        <img class="avatar" :src="characterPortrait" alt="avatar">
        <div class="flex-grow">
            <div class="title">
                <span class="end-cause">
                    <img :src="deadPlayerInfo.getEndCauseIcon()" alt="alive">
                    {{ deadPlayerInfo.endCauseName }}
                </span>
                <span :class="{ mush: player.isMush }" class="score">
                    {{ player.triumph?.quantity }}
                    <img
                        v-if="player.isMush"
                        :src="getImgUrl('ui_icons/player_variables/triumph_mush.png')"
                         alt="triumph"
                    >
                    <img v-else :src="getImgUrl('ui_icons/player_variables/triumph.png')" alt="triumph">
                </span>
            </div>
            <GameSummary
                :triumph-gains="deadPlayerInfo.triumphGains"
                :player-highlights="deadPlayerInfo.playerHighlights"
                :statistic-gains="deadPlayerInfo.statisticGains"
            />
        </div>
    </div>
</template>

<script setup lang="ts">
import {computed} from "vue";
import {Player} from "@/entities/Player";
import {DeadPlayerInfo} from "@/entities/DeadPlayerInfo";
import {characterEnum} from "@/enums/character";
import {getImgUrl} from "@/utils/getImgUrl";
import GameSummary from "@/components/Game/GameSummary.vue";

const props = defineProps<{ player: Player, deadPlayerInfo: DeadPlayerInfo }>();

const characterPortrait = computed((): string => characterEnum[props.player.character.key].portrait ?? "");
</script>

<style lang="scss" scoped>
.summary-wrapper {
    flex-direction: row;
    flex: 1;
    margin-top: 1em;

    .avatar {
        width: fit-content;
        height: fit-content;
        opacity: .7;
        mask-image: radial-gradient(ellipse 100% 100%, black 30%, transparent 50%);
    }

    .title {
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1em;
        padding-left: 10px;

        .end-cause, .score {
            font-size: 1.3em;
            font-weight: 400;
        }

        .score {
            text-wrap: nowrap;
            font-family: $font-days-one;
            color: #01c3df;

            &.mush {
                color: $mushRed;
            }
        }
    }

    @media screen and (max-width: $breakpoint-desktop-s) {
        position: relative;
        overflow: hidden;

        .avatar {
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            pointer-events: none;
            z-index: 0;
        }

        .flex-grow {
            position: relative;
            z-index: 1;
            width: 100%;
        }
    }
}
</style>
