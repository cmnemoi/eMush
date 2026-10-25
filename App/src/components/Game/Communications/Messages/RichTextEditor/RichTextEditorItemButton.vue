<template>
    <button
        type="button"
        class="format-button"
        :disabled="item === undefined"
        @click="$emit('click')"
        :title="$t('game.communications.itemButtonDescription')"
    >

    <img :src="getImgUrl('achievements/explo_feed.png')" alt="item">

    </button>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import { getImgUrl } from "@/utils/getImgUrl";
import { Item } from "@/entities/Item";

export default defineComponent({
    name: "RichTextEditorItemButton",
    emits: ['click'],
    props: {
        item: {
            type: Item,
        },
    },
    setup() {

        return {
            getImgUrl
        };
    }
});
</script>

<style lang="scss" scoped>
.tab {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: visible;
    float: left;
    cursor: pointer;
    width: 31px;
    min-height: 25px;
    margin-right: 4px;

    * {
        z-index: 2;
    }

    &::after { // Background of the tab icons
        content: "";
        z-index: 1;
        position: absolute;
        width: 100%;
        height: 100%;
        background: #213578;

        @include corner-bezel(4.5px, 4.5px, 0);
    }

    &.checked,
    &.active,
    &:hover,
    &:focus {
        &::after {
            background: rgba(194, 243, 252, 1);
        }

        &.pirated::after { // Background of the tab icons
            background: rgba(255, 66, 89, 1);
        }
    }
}
</style>
