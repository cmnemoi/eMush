<template>
    <div class="crew">
        <div
            class="crew-card"
            :class="{ grayscale: !crewPlayer.isStillAlive() && !crewPlayer.hasGoodEndCause(crewPlayer.isMush) }"
            v-for="crewPlayer in players"
            :key="crewPlayer.id"
            @click="emit('toggleLike', crewPlayer.id)"
        >
            <img class="avatar" :src="characterEnum[crewPlayer.character.key].portrait">
            <span>
                <div class="flex-row charname">
                    <img class="char-head" :src="characterEnum[crewPlayer.character.key].head">
                    <span class="char-name-text">{{ crewPlayer.character.name }}</span>
                </div>
            </span>
            <span class="crew-info">
                <span class="crew-info-label">{{ $t('deathpage.death') }}</span>
                <span class="crew-info-value">
                    <span class="date-full">{{ formatDeathDate(crewPlayer.deathDay, crewPlayer.deathCycle) }}</span>
                    <span class="date-short">{{ formatDeathDateShort(crewPlayer.deathDay, crewPlayer.deathCycle) }}</span>
                </span>
            </span>
            <span class="crew-info">
                <span class="crew-info-label">{{ $t('deathpage.reason') }}</span>
                <span class="crew-info-value">
                    <img :src="crewPlayer.getEndCauseIcon()" class="end-cause-icon">
                    {{ crewPlayer.endCauseShortName }}
                </span>
            </span>
            <button class="like" :class="{'liked': isPlayerLiked(crewPlayer.id)}">
                {{ getNumberLikes(crewPlayer) }} <img :src="getImgUrl('dislike.png')">
            </button>
        </div>
    </div>
</template>

<script setup lang="ts">
import {useI18n} from "vue-i18n";
import {DeadPlayerInfo} from "@/entities/DeadPlayerInfo";
import {characterEnum} from "@/enums/character";
import {getImgUrl} from "@/utils/getImgUrl";

const {t} = useI18n();

const props = defineProps<{ players: DeadPlayerInfo[], likedPlayers: number[] }>();

const emit = defineEmits<{ toggleLike: [playerId: number] }>();

function formatDeathDate(deathDay: number | null, deathCycle: number | null): string {
    if (!deathDay || !deathCycle) {
        return '-';
    }
    return `${t('game.communications.day')} ${deathDay} - ${t('game.communications.cycle')} ${deathCycle}`;
}

function formatDeathDateShort(deathDay: number | null, deathCycle: number | null): string {
    if (!deathDay || !deathCycle) {
        return '-';
    }
    return `${deathDay}-${deathCycle}`;
}

function isPlayerLiked(playerId: number): boolean {
    return props.likedPlayers.includes(playerId);
}

function getNumberLikes(crewPlayer: DeadPlayerInfo): number {
    if (isPlayerLiked(crewPlayer.id)) {
        return crewPlayer.likes + 1;
    }
    return crewPlayer.likes;
}
</script>

<style lang="scss" scoped>
.crew {
    flex-direction: row;
    flex-wrap: wrap;
    justify-content: center;
    gap: 1em;
    margin-top: 2em;

    @media screen and (max-width: $breakpoint-mobile-l) {
        flex-direction: column;
        flex-wrap: nowrap;
        align-items: stretch;
        width: 100%;
        gap: .5em;
    }

    .crew-card {
        position: relative;
        overflow: hidden;
        align-items: center;
        width: 180px;
        padding: 1em .8em;
        text-align: center;
        border-radius: 5px;
        cursor: pointer;

        &::before {
            content: "";
            position: absolute;
            inset: 0;
            background: #222b6b;
            transition: background .15s;
        }

        &:hover::before {
            background: #283076;
        }

        &:hover .like {
            background: rgba(17, 84, 165, 1);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .15);

            &.liked {
                background: rgba(255, 54, 118, .7);
            }
        }

        &.grayscale::before {
            filter: grayscale(1);
        }

        .avatar {
            position: absolute;
            top: -.5em;
            left: 50%;
            transform: translateX(-50%);
            width: fit-content;
            height: fit-content;
            opacity: .40;
            mask-image: radial-gradient(ellipse 100% 100%, black 40%, transparent 50%);
            pointer-events: none;
            z-index: 0;
            filter: brightness(0.7);
        }

        &.grayscale .avatar {
            filter: grayscale(1) brightness(0.7);
        }

        > *:not(.avatar) {
            position: relative;
            z-index: 1;
        }

        .charname {
            font-size: 1.3em;
            gap: 0;

            .char-head {
                margin-right: .3em;
                object-fit: contain;
                filter: drop-shadow(0 0 0.5px #fff) drop-shadow(0 0 0.5px #fff);
            }
        }

        .crew-info {
            margin: .3em 0;

            .crew-info-label {
                display: block;
                font-size: 1.1em;
            }
            .crew-info-value {
                display: flex;
                justify-content: center;
                align-items: center;
                gap: 2px;
                font-size: .9em;

                .date-short {
                    display: none;
                }
            }
        }

        @media screen and (max-width: $breakpoint-desktop-s) {
            flex-direction: row;
            justify-content: flex-start;
            width: 100%;
            padding: .5em .8em;
            gap: .6em;
            text-align: left;

            &.grayscale::before {
                filter: none;
            }

            .avatar {
                display: none;
            }

            .charname {
                flex: 0 0 auto;
                font-size: 1em;

                .char-name-text {
                    display: none;
                }
            }

            .crew-info {
                flex: 0 0 60px;
                margin: 0;
                overflow: hidden;

                .crew-info-label {
                    display: none;
                }

                .crew-info-value {

                    .date-full {
                        display: none;
                    }

                    .date-short {
                        display: inline;
                        align-self: center;
                    }
                }

                &:last-of-type {
                    flex: 1 1 auto;
                    min-width: 0;

                    .crew-info-value {
                        justify-content: flex-start;
                    }
                }
            }

            button.like {
                flex: 0 0 auto;
                margin-left: auto;
            }
        }
    }

    button.like {
        cursor: pointer;
        color: white;
        font-weight: bold;
        padding: .2em .4em;
        margin-top: .8em;
        background: rgba(17, 84, 165, 0.7);
        border-radius: 4px;
        white-space: pre;

        transition: all .15s;

        img {
            vertical-align: middle;
        }

        &:hover, &:focus, &:active {
            background: rgba(17, 84, 165, 1);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .15);
        }

        &.liked {
            background: rgba(255, 54, 118, .5);

            &:hover, &:focus, &:active {
                background: rgba(255, 54, 118, .7);
            }
        }

        @media screen and (max-width: $breakpoint-mobile-l) {
            margin-top: 0;
        }
    }
}
</style>
