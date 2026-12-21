<template>
    <div class="item-container">
    <ItemCard v-for="item in terminal.items" :key="item.id" :item="item"></ItemCard>
    </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import { Terminal } from "@/entities/Terminal";
import ItemCard from "./ItemCard.vue";

export default defineComponent ({
    name: "DistillerTerminal",
    components: {
        ItemCard
    },
    props: {
        terminal: {
            type: Terminal,
            required: true
        }
    },
});
</script>

<style lang="scss" scoped>
.item-container {
    display: flex;
    flex-direction: row;
    align-items: stretch;
    padding-bottom: 0.3em;
    min-height: 310px;
    overflow-x: auto !important;
    scrollbar-color: #9fe8fc;
}
</style>
