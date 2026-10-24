<template>
    <Tippy tag="span">
        <button
            v-bind="$attrs"
            type="button"
            class="filter-toggle"
            :class="{ active }"
        >
            <img :src="img" :alt="title" draggable="false">
            <span v-if="crossed" class="cross">✕</span>
        </button>
        <template #content>
            <h1>{{ title }}</h1>
        </template>
    </Tippy>
</template>

<script setup lang="ts">
defineOptions({ inheritAttrs: false });

defineProps<{
    img: string;
    title: string;
    active: boolean;
    crossed?: boolean;
}>();
</script>

<style lang="scss" scoped>
.filter-toggle {
    position: relative;
    padding: 2px;
    user-select: none;
    touch-action: manipulation;

    img {
        filter: grayscale(1) brightness(1.3) drop-shadow(0 0 0.5px #000) drop-shadow(0 0 0.5px #000);
        opacity: .75;
        transition: filter .15s, opacity .15s;
    }

    &:hover img, &:focus-visible img {
        opacity: 1;
    }

    &.active img {
        filter: drop-shadow(0 0 0.5px #000) drop-shadow(0 0 0.5px #000);
        opacity: 1;
    }

    .cross {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: $mushRed;
        font-weight: bold;
        font-size: 13px;
        line-height: 1;
        text-shadow:
            -1px -1px 0 black, 0 -1px 0 black, 1px -1px 0 black,
            -1px 0 0 black, 1px 0 0 black,
            -1px 1px 0 black, 0 1px 0 black, 1px 1px 0 black;
        pointer-events: none;
    }
}
</style>
