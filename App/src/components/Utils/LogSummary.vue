<template>
    <div class="wrapper">
        <span v-for="(log, index) in logs" :key="index">
            <span v-html="formatText(`:ic_point1: ${log}`)"></span>
        </span>
    </div>
</template>

<script setup lang="ts">
import {formatText} from "@/utils/formatText";

defineProps<{ logs: string[] }>();
</script>

<style scoped lang="scss">
.wrapper {
    gap: 8px;
}
</style>