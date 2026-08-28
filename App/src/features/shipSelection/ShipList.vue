<template>
    <section class="ship-panel">
        <h2 class="panel-title">{{ $t('charSelection.selectShip') }}</h2>
        <div class="ship-columns">
            <span class="col-ship">{{ $t('charSelection.shipColumn') }}</span>
            <span class="col-crew">{{ $t('charSelection.crewColumn') }}</span>
            <span></span>
        </div>
        <ul class="ship-list">
            <li v-for="(ship, index) in ships" :key="ship.language" :style="`--rank: ${index}`">
                <button
                    type="button"
                    class="ship"
                    :data-testid="`ship-${ship.language}`"
                    @click="$emit('board', ship.language)"
                >
                    <img class="flag" :src="ship.flag" :alt="ship.name">
                    <span class="name">{{ ship.name }}</span>
                    <span class="seats-left" :class="{ urgent: isAlmostFull(ship) }" v-if="isInPartance(ship)">
                        {{ $t('charSelection.freeSeats', { count: freeSeats(ship) }, freeSeats(ship)) }}
                    </span>
                    <span class="seats-left new-ship" v-else>{{ $t('charSelection.newShip') }}</span>
                    <span class="crew" v-if="isInPartance(ship)">
                        <span class="berth">
                            <img
                                v-for="seat in ship.maxPlayers"
                                :key="seat"
                                :src="getImgUrl(seat <= (ship.currentPlayers ?? 0) ? 'p_alive.png' : 'p_cryo.png')"
                                :class="{ free: seat > (ship.currentPlayers ?? 0) }"
                                alt=""
                            >
                        </span>
                        <span class="count">{{ ship.currentPlayers }}/{{ ship.maxPlayers }}</span>
                    </span>
                    <span class="crew" v-else></span>
                    <span class="join">{{ $t('charSelection.join') }}</span>
                </button>
            </li>
        </ul>
    </section>
</template>

<script setup lang="ts">
import { getImgUrl } from "@/utils/getImgUrl";
import { freeSeats, isAlmostFull, isInPartance, Ship } from "./models";

defineProps<{ ships: Ship[] }>();
defineEmits<{ board: [language: string] }>();
</script>

<style lang="scss" scoped>
$ship-grid: 16px minmax(10rem, 1.5fr) minmax(14rem, 1.1fr) 9rem;

.ship-panel {
    width: 100%;
    margin-bottom: 1.5em;
    background-color: rgba(34, 38, 102, 0.85);
    box-shadow: inset 0 0 35px 25px rgba(15, 89, 171, 0.4), 0 4px 16px rgba(0, 0, 0, 0.4);

    @include corner-bezel(14px);
}

.panel-title {
    margin: 0;
    padding: .6em 1em .5em;
    font-family: $font-days-one;
    font-size: 1.35em;
    font-weight: 400;
    letter-spacing: .015em;
    text-align: center;
    text-transform: uppercase;
    color: #e6ecff;
    text-shadow: 0 2px 0 rgba(9, 10, 97, 0.85);
    background: rgba(9, 10, 97, 0.45);
    border-bottom: 1px solid rgba(15, 89, 171, 0.55);
}

.ship-columns {
    display: grid;
    grid-template-columns: $ship-grid;
    align-items: center;
    gap: 0 .75rem;
    padding: .7em 16px .45em;
    color: #7f97e8;
    font-size: .76em;
    font-weight: 700;
    letter-spacing: .09em;
    text-transform: uppercase;

    .col-ship { grid-column: 1 / 3; }
    .col-crew { text-align: center; }
}

.ship-list {
    flex-direction: column;

    li + li .ship { border-top: 1px solid rgba(15, 89, 171, 0.4); }

    li:nth-child(even) { background: rgba(15, 89, 171, 0.15); }
}

.ship {
    display: grid;
    grid-template-columns: $ship-grid;
    grid-template-areas:
        "flag name  crew join"
        "flag seats crew join";
    align-items: center;
    gap: 0 .75rem;
    width: 100%;
    padding: .45em 16px .5em;
    border: 0;
    border-radius: 0;
    color: #f2f5ff;
    text-align: left;
    cursor: pointer;
    background: transparent;

    transition: background .12s ease;

    &:hover, &:focus-visible { background: rgba(58, 106, 171, 0.45); }
    &:active { background: rgba(9, 10, 97, 0.6); }

    &:focus-visible {
        outline: 2px solid $lightOrange;
        outline-offset: -2px;
    }
}

.flag {
    grid-area: flag;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.6);
}

.name {
    grid-area: name;
    font-size: 1.1em;
    font-weight: 700;
    letter-spacing: .02em;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.55);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.seats-left {
    grid-area: seats;
    color: #88a6fe;
    font-size: .82em;
    white-space: nowrap;

    &.new-ship { font-style: italic; }

    &.urgent {
        color: $cyan;
        font-weight: 700;
    }
}

.crew {
    grid-area: crew;
    justify-self: center;
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: center;
    gap: .55em;
    padding: 2px 8px;
    background: rgba(9, 10, 97, 0.35);
    border-radius: 3px;

    &:empty { background: none; box-shadow: none; }

    .berth {
        display: flex;
        flex-direction: row;
        align-items: flex-end;

        img {
            flex: 0 0 7px;
            width: 7px;
            height: 15px;
            object-fit: contain;
            image-rendering: pixelated;

            &.free { opacity: .55; }
        }
    }

    .count {
        font-family: $font-days-one;
        font-size: .85em;
        letter-spacing: .04em;
        color: #ccd6ff;
    }
}

.join {
    grid-area: join;
    align-self: center;

    @include button-style(1rem);

    & {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 30px;
        padding: .2em .9em .3em;
        white-space: nowrap;
        filter: saturate(0.85) brightness(0.9);
    }

    @media screen and (max-width: $breakpoint-desktop-m) {
        font-size: 1rem;
    }

    @media screen and (max-width: $breakpoint-desktop-s) {
        min-height: 44px;
        min-width: 104px;
        padding: .2em 1em .3em;
        font-size: 1.15rem;
    }
}

.ship-list li {
    animation: ship-hail .3s ease-out backwards;
    animation-delay: calc(var(--rank) * 60ms);
}

@keyframes ship-hail {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: none; }
}

@media (prefers-reduced-motion: reduce) {
    .ship-list li { animation: none; }
}

@media screen and (max-width: $breakpoint-desktop-s) {
    .ship-columns { display: none; }

    .ship {
        grid-template-columns: 16px minmax(0, 1fr) auto;
        grid-template-areas:
            "flag  name  join"
            "seats seats join";
        row-gap: 3px;
        padding: .6em 10px .65em;
    }

    .flag { align-self: center; }

    .name { font-size: 1.2em; }

    .seats-left { font-size: .95em; }

    .crew {
        grid-area: seats;
        justify-self: end;
        padding: 1px 6px;

        .berth { display: none; }
    }

    .join { grid-row: 1 / -1; }
}
</style>
