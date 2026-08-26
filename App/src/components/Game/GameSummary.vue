<template>
    <div class="tabs">
        <span
            v-for="(title, tab) in tabs"
            :key="tab"
            class="tab"
            :class="{ active: activeTab === tab }"
            @click="activeTab = tab"
            v-html="formatText($t(title))"
        />
    </div>

    <div class="logs">
        <StatisticsSummary  v-if="activeTab === TABS.STATISTICS"  :statistic-gains="statisticGains" show-hint/>
        <LogSummary v-else-if="activeTab === TABS.TRIUMPH"  :logs="triumphGains"/>
        <LogSummary v-else-if="activeTab === TABS.HIGHLIGHTS"  :logs="playerHighlights"/>
    </div>
</template>

<script lang="ts" setup>
import {ref} from 'vue';
import {formatText} from '@/utils/formatText';
import {StatisticGain} from '@/entities/StatisticGain';
import StatisticsSummary from "@/components/Utils/StatisticsSummary.vue";
import LogSummary from "@/components/Utils/LogSummary.vue";

defineProps<{
    statisticGains: StatisticGain[],
    triumphGains: string[],
    playerHighlights: string[]
}>();
enum TABS {
    STATISTICS = 'statistics',
    TRIUMPH = 'triumph',
    HIGHLIGHTS = 'highlights',
}
const tabs = {
    [TABS.STATISTICS]: 'deathpage.statistics',
    [TABS.TRIUMPH]: 'deathpage.triumph',
    [TABS.HIGHLIGHTS]: 'deathpage.highlights',
};
const activeTab = ref(TABS.STATISTICS);
</script>

<style lang="scss" scoped>
.tabs {
    flex-direction: row;
    white-space: preserve;

    .tab {
        display: inline-flex;
        cursor: pointer;
        opacity: .6;
        padding: 5px 10px;
        border-radius: 5px 5px 0 0;
        text-wrap: nowrap;

        &:hover, &:focus, &:active, &.active {
            opacity: 1;
        }

        &.active {
            background: #222b6b;
            border-top: 1px solid #3d4dbf;
        }
    }
}

.logs {
    max-height: 390px;
    overflow-y: auto;
    border-top: 1px solid #3d4dbf;
    padding: 1em;
}
</style>
