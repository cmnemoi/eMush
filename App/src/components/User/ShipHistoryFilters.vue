<template>
    <form class="ship-history-filters" @submit.prevent>
        <div class="filters">
            <CountFilterToggle
                v-model="draft.triumph"
                :img="getImgUrl('ui_icons/player_variables/triumph.png')"
                :title="$t('userProfile.shipHistory.filters.triumph')"
            />
            <FilterToggleIcon
                :img="getImgUrl('status/berzerk.png')"
                :title="$t(WAS_MUSH_LABELS[String(draft.wasMush)])"
                :active="draft.wasMush !== null"
                :crossed="draft.wasMush === false"
                :aria-pressed="draft.wasMush !== null"
                @click="draft.wasMush = nextPresence(draft.wasMush)"
            />
            <FilterToggleIcon
                v-if="canFilterSharedShips"
                :img="getImgUrl('ready.png')"
                :title="$t(SHARED_WITH_VIEWER_LABELS[String(draft.sharedWithViewer)])"
                :active="draft.sharedWithViewer !== null"
                :crossed="draft.sharedWithViewer === false"
                :aria-pressed="draft.sharedWithViewer !== null"
                @click="draft.sharedWithViewer = nextPresence(draft.sharedWithViewer)"
            />
            <span v-if="hasHighlightOptions" class="separator" role="separator" />
            <template v-for="(highlightCount, index) in draft.highlightCounts" :key="highlightCount.highlight">
                <CountFilterToggle
                    v-if="isHighlightAvailable(highlightCount.highlight)"
                    v-model="draft.highlightCounts[index]"
                    :img="ShipHighlightRecord[highlightCount.highlight].img"
                    :title="$t(ShipHighlightRecord[highlightCount.highlight].title)"
                />
            </template>
            <FilterToggleIcon
                v-for="highlight in uncountedHighlightOptions"
                :key="highlight"
                :img="ShipHighlightRecord[highlight].img"
                :title="$t(ShipHighlightRecord[highlight].title)"
                :active="highlightPresence(highlight) !== null"
                :crossed="highlightPresence(highlight) === false"
                :aria-pressed="highlightPresence(highlight) !== null"
                @click="cycleHighlightPresence(highlight)"
            />
        </div>

        <div class="end">
            <div class="subsection">
                <span class="subsection-title">{{ $t('userProfile.shipHistory.filters.ship') }}</span>
                <div class="subsection-fields">
                    <label>
                        <img :src="getImgUrl('comms/calendar.png')" alt="">
                        {{ $t('userProfile.shipHistory.filters.days') }}
                        <NumberFilterInput v-model="draft.shipDays" />
                    </label>
                    <label>
                        <select v-model="draft.shipEndCause" :aria-label="$t('userProfile.shipHistory.filters.endCause')">
                            <option :value="null">{{ $t('userProfile.shipHistory.filters.anyEndCause') }}</option>
                            <option
                                v-for="endCause in shipEndCauseOptions"
                                :key="endCause"
                                :value="endCause"
                            >
                                {{ $t(`ranking.endCause.${endCause}`) }}
                            </option>
                        </select>
                    </label>
                </div>
            </div>
            <div class="subsection">
                <span class="subsection-title">{{ $t('userProfile.shipHistory.filters.character') }}</span>
                <div class="subsection-fields">
                    <label>
                        <img :src="getImgUrl('comms/calendar.png')" alt="">
                        {{ $t('userProfile.shipHistory.filters.days') }}
                        <NumberFilterInput v-model="draft.playerDays" />
                    </label>
                    <label>
                        <select v-model="draft.playerEndCause" :aria-label="$t('userProfile.shipHistory.filters.endCause')">
                            <option :value="null">{{ $t('userProfile.shipHistory.filters.anyEndCause') }}</option>
                            <option
                                v-for="endCause in playerEndCauseOptions"
                                :key="endCause"
                                :value="endCause"
                            >
                                {{ $t(`theEnd.endCause.${endCause}`) }}
                            </option>
                        </select>
                    </label>
                </div>
            </div>
            <div class="subsection">
                <span class="subsection-title">{{ $t('userProfile.shipHistory.sort.title') }}</span>
                <div class="subsection-fields">
                    <ShipHistorySortInput v-model="draft.sort" :available-highlights="options.highlights" />
                </div>
            </div>
        </div>

        <div class="filter-actions">
            <button type="button" class="action-button" @click="reset">{{ $t('userProfile.shipHistory.filters.reset') }}</button>
        </div>
    </form>
</template>

<script setup lang="ts">
import CountFilterToggle from '@/components/User/CountFilterToggle.vue';
import FilterToggleIcon from '@/components/User/FilterToggleIcon.vue';
import NumberFilterInput from '@/components/User/NumberFilterInput.vue';
import ShipHistorySortInput from '@/components/User/ShipHistorySortInput.vue';
import { PLAYER_END_CAUSES, SHIP_END_CAUSES } from '@/enums/endcause.enum';
import { ShipHighlightEnum, ShipHighlightRecord, UNCOUNTED_SHIP_HIGHLIGHTS } from '@/enums/ship_highlight.enum';
import { emptyShipHistoryFilters, nextPresence, ShipHistoryFilterOptions, ShipHistoryFilters } from '@/features/userProfile/models';
import { getImgUrl } from '@/utils/getImgUrl';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

// Lets the user finish typing a number before reloading the history.
const APPLY_DELAY_MS = 300;

const WAS_MUSH_LABELS: Record<string, string> = {
    null: 'userProfile.shipHistory.filters.anyRole',
    true: 'userProfile.shipHistory.filters.wasMush',
    false: 'userProfile.shipHistory.filters.wasHuman'
};

const SHARED_WITH_VIEWER_LABELS: Record<string, string> = {
    null: 'userProfile.shipHistory.filters.anySharing',
    true: 'userProfile.shipHistory.filters.sharedWithViewer',
    false: 'userProfile.shipHistory.filters.notSharedWithViewer'
};

const props = defineProps<{ options: ShipHistoryFilterOptions; canFilterSharedShips: boolean; }>();

const emit = defineEmits<{ apply: [filters: ShipHistoryFilters] }>();

const shipEndCauseOptions = computed(() => SHIP_END_CAUSES.filter(endCause => props.options.shipEndCauses.includes(endCause)));
const playerEndCauseOptions = computed(() => PLAYER_END_CAUSES.filter(endCause => props.options.playerEndCauses.includes(endCause)));
const isHighlightAvailable = (highlight: ShipHighlightEnum): boolean => props.options.highlights.includes(highlight);
const uncountedHighlightOptions = computed(() => UNCOUNTED_SHIP_HIGHLIGHTS.filter(isHighlightAvailable));
const hasHighlightOptions = computed((): boolean => props.options.highlights.length > 0);

const draft = ref<ShipHistoryFilters>(emptyShipHistoryFilters());
let applyTimer: ReturnType<typeof setTimeout> | null = null;

const cancelPendingApply = () => {
    if (applyTimer) {
        clearTimeout(applyTimer);
        applyTimer = null;
    }
};

// The draft keeps being edited after being applied: emit a copy.
const apply = () => emit('apply', JSON.parse(JSON.stringify(draft.value)));

const applyAfterDelay = () => {
    cancelPendingApply();
    applyTimer = setTimeout(apply, APPLY_DELAY_MS);
};

const highlightPresence = (highlight: ShipHighlightEnum): boolean | null => {
    if (draft.value.achievedHighlights.includes(highlight)) {
        return true;
    }
    return draft.value.missedHighlights.includes(highlight) ? false : null;
};

const without = (highlights: ShipHighlightEnum[], highlight: ShipHighlightEnum): ShipHighlightEnum[] =>
    highlights.filter(selected => selected !== highlight);

const setHighlightPresence = (highlight: ShipHighlightEnum, presence: boolean | null) => {
    const achieved = without(draft.value.achievedHighlights, highlight);
    const missed = without(draft.value.missedHighlights, highlight);
    draft.value.achievedHighlights = presence === true ? [...achieved, highlight] : achieved;
    draft.value.missedHighlights = presence === false ? [...missed, highlight] : missed;
};

const cycleHighlightPresence = (highlight: ShipHighlightEnum) => {
    setHighlightPresence(highlight, nextPresence(highlightPresence(highlight)));
};

const reset = () => {
    draft.value = emptyShipHistoryFilters();
};

watch(draft, applyAfterDelay, { deep: true });
onBeforeUnmount(cancelPendingApply);
</script>

<style lang="scss" scoped>
.ship-history-filters {
    display: flex;
    flex-direction: column;
    gap: .6em;
    padding: 1em 1em 0;

    .filters, .end {
        display: flex;
        flex-direction: row;
        flex-wrap: wrap;
        align-items: center;
        gap: .6em 1.2em;
        padding: .1em .8em;
    }

    label {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .separator {
        align-self: stretch;
        width: 1px;
        background-color: rgba(56, 127, 255, .5);
    }

    select {
        @include form-field;

        max-width: 16em;
        padding: .15em .4em;
    }

    .subsection {
        display: flex;
        flex-direction: column;
        gap: .3em;

        .subsection-title {
            font-variant: small-caps;
            opacity: .8;
        }

        .subsection-fields {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            gap: .6em 1.2em;
        }
    }

    .filter-actions {
        display: flex;
        flex-direction: row;
        justify-content: center;
        gap: .6em;
    }
}
</style>
