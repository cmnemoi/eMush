<template>
    <div class="box-container" :class="{ 'ship-list-view': !boardedShip }">
        <Spinner :loading="loading"></Spinner>
        <span v-if="error" class="error" v-html="$t(['errors', error].join('.'))"></span>
        <ShipList v-if="!boardedShip" :ships="ships" @board="boardShip" />
        <template v-else>
            <a href="#" class="back" @click.prevent="backToShips">
                <img :src="getImgUrl('blue-arrow.png')" alt="">
                <span>{{ $t('charSelection.backToShips') }}</span>
            </a>
            <CharacterPicker />
        </template>
    </div>
</template>

<script setup lang="ts">
import { computed, onMounted } from "vue";
import { useStore } from "vuex";
import Spinner from "@/components/Utils/Spinner.vue";
import { getImgUrl } from "@/utils/getImgUrl";
import CharacterPicker from "./CharacterPicker.vue";
import ShipList from "./ShipList.vue";
import { Ship } from "./models.js";

const store = useStore();

const ships = computed<Ship[]>(() => store.getters['gameSelection/ships']);
const boardedShip = computed<string | null>(() => store.getters['gameSelection/boardedShip']);
const loading = computed<boolean>(() => store.getters['gameSelection/loading']);
const error = computed<string | null>(() => store.getters['gameSelection/error']);

const boardShip = (language: string) => store.dispatch('gameSelection/boardShip', language);
const backToShips = () => store.dispatch('gameSelection/backToShips');

onMounted(() => store.dispatch('gameSelection/loadShips'));
</script>

<style lang="scss" scoped>
@use "sass:color";

.box-container.ship-list-view {
    padding: 0 0 24px;

    &::after { display: none; }
}

.error {
    align-self: center;
    margin: 1em 0;
    padding: .3em .8em;
    background: color.adjust($red, $alpha: -0.7);
    border: 1px solid $red;
    border-radius: 6px;
    font-size: .9em;
    font-style: italic;

    :deep(a) { color: $green; }
}

.back {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: .7em;
    align-self: flex-start;
    margin: .3em 0 .6em 12px;
    color: $lightCyan;
    font-size: 1.05em;
    font-weight: 400;
    letter-spacing: .01em;
    text-decoration: none;

    img { align-self: center; }

    span { position: relative; top: -1px; }

    &:hover, &:focus-visible { color: $brightCyan; }
}
</style>
