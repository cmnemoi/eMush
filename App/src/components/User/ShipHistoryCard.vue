<template>
    <router-link
        class="ship-card"
        :to="{ name: 'TheEnd', params: { closedDaedalusId: entry.daedalusId } }"
    >
        <span class="background" :style="shipBackgroundStyle"/>

        <div class="card-info">
            <img :src="getImgUrl('comms/calendar.png')">
            <span>{{ $t('userProfile.shipHistory.shipEnd') }}</span>
            <span>{{ formatDayCycle(entry.shipEndDay, entry.shipEndCycle, true) }}</span>
        </div>

        <div class="card-info center">
            <img class="outline" :src="shipEnding.icon">
            <span>{{ $t(`theEnd.endCause.${entry.shipEndCauseKey}`) }}</span>
        </div>
        <div v-if="entry.highlights.length > 0" class="highlights">
            <Tippy
                v-for="highlight in entry.highlights"
                :key="highlight.key"
                tag="span"
                class="highlight"
            >
                <img class="outline" :src="ShipHighlightRecord[highlight.key].img">
                <span v-if="highlight.count !== null" class="highlight-count">{{ highlight.count }}</span>
                <template #content>
                    <h1>{{ $t(ShipHighlightRecord[highlight.key].title) }}</h1>
                    <p>{{ $t(ShipHighlightRecord[highlight.key].description, { count: highlight.count }) }}</p>
                </template>
            </Tippy>
        </div>

        <div class="band" :style="bandStyle">
            <div class="card-info justify-space-between">
                <span class="card-info">
                    <img class="outline" :src="character.head">
                    <span class="charname">{{ character.name }}</span>
                </span>
                <span class="score" :class="{ mush: entry.isMush }" v-html="formatText(entry.triumph)"/>
            </div>

            <div class="card-info">
                <img :src="getImgUrl('comms/calendar.png')">
                <span>{{ $t('userProfile.shipHistory.characterEnd') }}</span>
                <span class="nowrap">{{ formatDayCycle(entry.dayDeath, entry.cycleDeath, true) }}</span>
            </div>

            <div class="card-info hanging">
                <img class="outline" :src="getEndCauseIcon(entry.endCauseKey, entry.isMush)">
                <span>{{ entry.endCause }}</span>
            </div>
        </div>

        <!-- Looks like a button, but the whole card is the link: a link cannot contain another one. -->
        <span class="go-to-the-end">
            <img :src="getImgUrl('ui_icons/right.png')">
            {{ $t('ranking.goToTheEnd') }}
        </span>
    </router-link>
</template>

<script setup lang="ts">
import { ShipHistoryEntry } from '@/features/userProfile/models';
import { getImgUrl } from '@/utils/getImgUrl';
import { formatDayCycle } from '@/utils/formatDayCycle';
import { computed } from 'vue';
import { formatText } from "@/utils/formatText";
import { characterEnum } from '@/enums/character';
import { getEndCauseIcon } from "@/utils/endCause";
import { EndCauseEnum, getEndCauseConfig } from "@/enums/endcause.enum";
import { ShipHighlightRecord } from "@/enums/ship_highlight.enum";

const props = defineProps<{ entry: ShipHistoryEntry; }>();
const character = computed(() => characterEnum[props.entry.character]);
const shipEnding = computed(() => getEndCauseConfig(props.entry.shipEndCauseKey as EndCauseEnum));
const shipBackgroundStyle = computed(() => ({
    backgroundImage: `url(${shipEnding.value.img})`,
    '--x': shipEnding.value.cardPosition.x,
    '--y': shipEnding.value.cardPosition.y
}));
const bandStyle = computed(() => ({
    '--band-bg': `url(${character.value.portrait})`,
    '--band-x': character.value.bandPosition?.x ?? 50,
    '--band-y': character.value.bandPosition?.y ?? 20
}));
</script>

<style lang="scss" scoped>
.outline {
    filter: drop-shadow(0 0 0.2px #000) drop-shadow(0 0 0.2px #000);
}

.nowrap {
    white-space: nowrap;
}

.ship-card {
    @include high-contrast-text;

    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.8em;
    width: 200px;
    height: 255px;
    padding: 1em .8em .6em;
    text-decoration: none;
    text-align: center;
    color: inherit;
    border: 1px solid rgba(56, 127, 255, .35);
    transition: border-color .15s;

    @media screen and (max-width: $breakpoint-desktop-m) {
        width: 190px;
    }
    @media screen and (max-width: $breakpoint-desktop-s) {
        width: 170px;
    }
    @media screen and (max-width: $breakpoint-mobile-l) {
        height: 265px;
        gap: 0.4em;
    }

    &::before {
        content: "";
        position: absolute;
        inset: 0;
        background: #181d52;
        transition: background .15s;
    }

    &:hover, &:focus-visible {
        border-color: rgba(56, 127, 255, .8);
    }

    &:hover::before, &:focus-visible::before {
        background: #283076;
    }

    .background {
        position: absolute;
        inset: 0;
        background-position: calc(var(--x) * 1%) calc(var(--y) * 1%);
        background-size: auto 275px;
        background-repeat: no-repeat;
        opacity: .35;
        pointer-events: none;
        z-index: 0;
        filter: brightness(.7);
    }

    > *:not(.background) {
        z-index: 1;
    }

    .card-info {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 4px;
        text-align: left;
        font-size: .9em;

        &.center {
            text-align: center;
            display: block;

            img {
                vertical-align: text-bottom;
                margin-right: .3em;
            }
        }

        &.hanging {
            align-items: flex-start;

            img {
                flex-shrink: 0;
                margin-top: calc((1lh - 16px) / 2);
            }
        }

        .charname {
            font-size: 1.3em;
        }
    }

    .highlights {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: center;

        gap: .5em;

        .highlight {
            position: relative;

            .highlight-count {
                @include icon-count;
            }
        }
    }

    .band {
        position: relative;
        align-self: stretch;
        gap: 0.3em;
        height: 80px;
        margin: auto -.8em 0;
        padding: .3em .8em .5em;
        overflow: hidden;
        border-top: 1px solid rgba(255, 255, 255, .1);
        background: #1b2256;

        @media screen and (max-width: $breakpoint-mobile-l) {
            height: 90px;
        }

        &::before {
            content: "";
            position: absolute;
            inset: 0;
            background: var(--band-bg) calc(var(--band-x) * 1%) calc(var(--band-y) * 1%) / cover no-repeat;
            opacity: .25;
            pointer-events: none;
        }

        > * {
            position: relative;
        }

        .score {
            font-family: $font-days-one;
            font-size: 1.1em;
            color: #01c3df;
            white-space: nowrap;

            &.mush {
                color: $mushRed;
            }
        }
    }

    .go-to-the-end {
        @include button-style(.85rem);
    }
}
</style>
