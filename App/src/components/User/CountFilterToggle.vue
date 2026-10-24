<template>
    <span class="count-filter">
        <FilterToggleIcon
            :img="img"
            :title="title"
            :active="model.enabled"
            :aria-pressed="model.enabled"
            @click="toggle"
        />
        <NumberFilterInput v-if="model.enabled" v-model="count" />
    </span>
</template>

<script setup lang="ts">
import FilterToggleIcon from '@/components/User/FilterToggleIcon.vue';
import NumberFilterInput from '@/components/User/NumberFilterInput.vue';
import { atLeastOneNumberFilter, NumberFilter, ToggleableNumberFilter } from '@/features/userProfile/models';
import { computed } from 'vue';

defineProps<{ img: string; title: string; }>();

const model = defineModel<ToggleableNumberFilter>({ required: true });

const count = computed({
    get: (): NumberFilter => model.value.count,
    set: (count: NumberFilter) => {
        model.value = { ...model.value, count };
    }
});

const toggle = () => {
    model.value = { ...model.value, enabled: !model.value.enabled, count: atLeastOneNumberFilter() };
};
</script>

<style lang="scss" scoped>
.count-filter {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
</style>
