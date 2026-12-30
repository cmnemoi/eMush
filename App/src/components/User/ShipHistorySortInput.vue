<template>
    <span class="sort-input">
        <select v-model="criterion" :aria-label="$t('userProfile.shipHistory.sort.title')">
            <option v-for="option in options" :key="option" :value="option">
                {{ $t(criterionLabel(option)) }}
            </option>
        </select>
        <Tippy tag="span">
            <button type="button" :aria-label="$t(directionLabel)" @click="toggleDirection">
                {{ isAscending ? '▲' : '▼' }}
            </button>
            <template #content>{{ $t(directionLabel) }}</template>
        </Tippy>
    </span>
</template>

<script setup lang="ts">
import { COUNTED_SHIP_HIGHLIGHTS, ShipHighlightEnum, ShipHighlightRecord } from '@/enums/ship_highlight.enum';
import { ShipHistorySort, ShipHistorySortCriterion, ShipHistorySortField, SortDirection } from '@/features/userProfile/models';
import { computed } from 'vue';

const FIELD_LABELS: Record<ShipHistorySortField, string> = {
    [ShipHistorySortField.FINISHED_AT]: 'userProfile.shipHistory.sort.finishedAt',
    [ShipHistorySortField.SHIP_DAYS]: 'userProfile.shipHistory.sort.shipDays',
    [ShipHistorySortField.PLAYER_DAYS]: 'userProfile.shipHistory.sort.playerDays',
    [ShipHistorySortField.TRIUMPH]: 'userProfile.shipHistory.filters.triumph'
};

const props = defineProps<{ availableHighlights: string[]; }>();
const model = defineModel<ShipHistorySort>({ required: true });

const options = computed((): ShipHistorySortCriterion[] => [
    ...Object.values(ShipHistorySortField),
    ...COUNTED_SHIP_HIGHLIGHTS.filter(highlight => props.availableHighlights.includes(highlight))
]);
const criterion = computed({
    get: (): ShipHistorySortCriterion => model.value.criterion,
    set: (newCriterion: ShipHistorySortCriterion) => {
        model.value = { ...model.value, criterion: newCriterion };
    }
});
const isAscending = computed((): boolean => model.value.direction === SortDirection.ASCENDING);
const directionLabel = computed((): string => `userProfile.shipHistory.sort.${isAscending.value ? 'ascending' : 'descending'}`);

function isHighlight(option: ShipHistorySortCriterion): option is ShipHighlightEnum {
    return option in ShipHighlightRecord;
}

function criterionLabel(option: ShipHistorySortCriterion): string {
    return isHighlight(option) ? ShipHighlightRecord[option].title : FIELD_LABELS[option];
}

function toggleDirection() {
    model.value = { ...model.value, direction: isAscending.value ? SortDirection.DESCENDING : SortDirection.ASCENDING };
}
</script>

<style lang="scss" scoped>
.sort-input {
    display: inline-flex;
    align-items: center;
    gap: 5px;

    select {
        @include form-field;

        max-width: 16em;
        padding: .15em .4em;
    }

    button {
        padding: 2px 4px;
        color: inherit;
        opacity: .7;
        touch-action: manipulation;

        &:hover, &:focus-visible {
            opacity: 1;
        }
    }
}
</style>
