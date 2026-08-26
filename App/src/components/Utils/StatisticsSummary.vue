<template>
    <div class="wrapper">
        <Tippy
            v-for="stat in sortedRareThenCount"
            :key="stat.key"
            :class="{ 'stat': true, rare: stat.isRare }"
            tag="span"
        >
            <div class="stat-item" :class="{ rare: stat.isRare }">
                <img class="stat-icon" :src="StatisticRecords[stat.key]?.icon ?? getImgUrl('infoalert.png')">
            </div>
            <div class="stat-name">
                {{ getStatName(stat) }}
            </div>
            <template #content>
                <p v-html="formatText(stat.description)" />
            </template>
        </Tippy>
        <em v-if="showHint" class="hint">{{ $t('deathpage.statisticsEndHint') }}</em>
    </div>
</template>

<script setup lang="ts">
import {StatisticGain} from "@/entities/StatisticGain";
import {StatisticRecords, StatisticStrategyEnum} from "@/features/achievements/enum";
import {getImgUrl} from "@/utils/getImgUrl";
import {Tippy} from "vue-tippy";
import {formatText} from "@/utils/formatText";
import {computed} from "vue";

const prop = defineProps<{ statisticGains: StatisticGain[], showHint: boolean }>();

const sortedRareThenCount = computed(() => {
    return [...prop.statisticGains].sort((a, b) => {
        if (a.isRare !== b.isRare) {
            return a.isRare ? -1 : 1;
        }
        return b.count - a.count;
    });
});

const getStatName = (stat: StatisticGain) => {
    if (stat.strategy === StatisticStrategyEnum.MAX) {
        if (!stat.existing) {
            return `${stat.name} (${stat.count})`;
        }
        return `${stat.name} (${stat.existing} -> ${ stat.count})`;
    }
    return `${stat.name} (+${ stat.count})`;
}
</script>

<style scoped lang="scss">
.wrapper {
    gap: 8px;

    .hint {
        font-size: 12px;
        opacity: 0.8;
    }

    .stat {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 8px;

        &.rare {
            color: #F0B449;
        }

        .stat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background-color: #292C69;
            border: 1px solid #3f5a70;
            border-radius: 4px;
            padding: 8px 4px;
            cursor: pointer;
            position: relative;
            transition: border-color 0.2s ease;
            min-width: 32px;
            height: 32px;

            &.rare {
                border-color: #F0B449 !important;
            }

            .stat-icon {
                max-width: 20px;
                max-height: 20px;
                object-fit: contain;
            }
        }

        .stat-name {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 2px;
        }
    }

    .stat:hover > .stat-item {
        border-color: white !important;
    }
}
</style>