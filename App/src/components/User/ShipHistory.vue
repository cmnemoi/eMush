<template>
    <ProfilePanel class="ship-history" :title="$t('userProfile.shipHistory.trips')">
        <template #title-actions>
            <Tippy tag="span">
                <button
                    class="filters-toggle"
                    :class="{ open: filtersOpen }"
                    type="button"
                    :aria-label="$t('userProfile.shipHistory.filters.title')"
                    :aria-expanded="filtersOpen"
                    @click="filtersOpen = !filtersOpen"
                >
                    <img :src="getImgUrl('achievements/search.png')" alt="">
                </button>
                <template #content>{{ $t('userProfile.shipHistory.filters.title') }}</template>
            </Tippy>
        </template>
        <ShipHistoryFilters
            v-show="filtersOpen"
            :key="userId"
            :options="filterOptions"
            :can-filter-shared-ships="canFilterSharedShips"
            @apply="applyFilters"
        />
        <div class="ship-history-cards">
            <Spinner :loading="loading && !hasLoadedOnce"/>
            <p v-if="hasLoadedOnce && shipsHistory.data.length === 0" class="no-ship">
                {{ $t('userProfile.shipHistory.noShip') }}
            </p>
            <div class="ship-cards" :class="{ refreshing: loading && hasLoadedOnce }">
                <ShipHistoryCard
                    v-for="entry in shipsHistory.data"
                    :key="entry.daedalusId"
                    :entry="entry"
                />
            </div>
            <div class="ship-cards-pagination">
                <Pagination
                    :model-value="currentPage"
                    :page-count="pageCount"
                    :click-handler="paginationClick"
                    :prev-text="$t('util.prev')"
                    :next-text="$t('util.next')"
                />
            </div>
        </div>
    </ProfilePanel>
</template>

<script setup lang="ts">
import Pagination from '@/components/Utils/Datatable/Pagination.vue';
import ProfilePanel from '@/components/User/ProfilePanel.vue';
import Spinner from '@/components/Utils/Spinner.vue';
import ShipHistoryCard from '@/components/User/ShipHistoryCard.vue';
import ShipHistoryFilters from '@/components/User/ShipHistoryFilters.vue';
import { emptyShipHistoryFilters, ShipHistory, ShipHistoryFilterOptions, ShipHistoryFilters as Filters } from '@/features/userProfile/models';
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useStore } from 'vuex';
import { useBreakpoint } from '@/utils/breakpoint';
import { getImgUrl } from '@/utils/getImgUrl';

const MOBILE_PAGE_SIZE = 4;
const MEDIUM_PAGE_SIZE = 6;
const LARGE_PAGE_SIZE = 8;

const route = useRoute();
const store = useStore();

const userId = computed((): string => route.params.userId as string);
const viewerUserId = computed((): string | null => store.getters['auth/userId']);
// Every ship of one's own history is shared with oneself.
const canFilterSharedShips = computed((): boolean => viewerUserId.value !== null && viewerUserId.value !== userId.value);
const language = computed((): string => store.getters['locale/currentLocale']);
const shipsHistory = computed((): ShipHistory => store.getters['userProfile/shipsHistory']);
const filterOptions = computed((): ShipHistoryFilterOptions => store.getters['userProfile/shipsHistoryFilterOptions']);
const loading = computed((): boolean => store.getters['userProfile/loading']);
const isMobile = useBreakpoint(660); // $breakpoint-desktop-s
const isMedium = useBreakpoint(960); // $breakpoint-desktop-m
const pageSize = computed((): integer => {
    if (isMobile.value) {
        return MOBILE_PAGE_SIZE;
    }
    return isMedium.value ? MEDIUM_PAGE_SIZE : LARGE_PAGE_SIZE;
});
const currentPage = ref<integer>(1);
const filtersOpen = ref(false);
const filters = ref<Filters>(emptyShipHistoryFilters());
const hasLoadedOnce = ref(false);
const pageCount = computed((): integer => Math.ceil(shipsHistory.value.totalItems / pageSize.value));

const loadData = async () => {
    await store.dispatch('userProfile/loadShipsHistory', {
        userId: userId.value,
        page: currentPage.value,
        itemsPerPage: pageSize.value,
        language: language.value,
        filters: filters.value
    });
    hasLoadedOnce.value = true;
};

const loadFilterOptions = () => store.dispatch('userProfile/loadShipsHistoryFilterOptions', userId.value);

const paginationClick = (page: integer) => {
    currentPage.value = page;
    loadData();
};

const applyFilters = (newFilters: Filters) => {
    filters.value = newFilters;
    currentPage.value = 1;
    loadData();
};

onMounted(() => {
    loadData();
    loadFilterOptions();
});
watch(language, () => loadData());
watch(route, () => {
    hasLoadedOnce.value = false;
    filters.value = emptyShipHistoryFilters();
    currentPage.value = 1;
    loadData();
    loadFilterOptions();
});
watch(pageSize, () => {
    currentPage.value = 1;
    loadData();
});
</script>

<style lang="scss" scoped>
.ship-history {
    margin-top: 1.5em;
    max-width: 920px;
    width: 100%;
    align-self: center;

    @media screen and (max-width: $breakpoint-mobile-l) {
        width: calc(100% + 40px);
    }

    .filters-toggle {
        padding: 2px;
        opacity: .7;
        transition: opacity .15s;

        &:hover, &:focus-visible, &.open {
            opacity: 1;
        }
    }

    .ship-history-cards {
        position: relative;
        padding: 1em 0.5em 0;

        .no-ship {
            text-align: center;
        }

        .ship-cards {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            justify-content: center;
            align-content: center;
            gap: 1em;
            transition: opacity .15s;

            @media screen and (max-width: $breakpoint-desktop-m) {
                gap: 0.8em;
            }
            @media screen and (max-width: $breakpoint-desktop-s) {
                gap: 0.6em;
            }
            @media screen and (max-width: $breakpoint-mobile-l) {
                gap: 0.4em;
            }

            &.refreshing {
                opacity: .5;
            }
        }

        .ship-cards-pagination {
            display: flex;
            align-items: center;
            padding: 10px;
        }
    }
}
</style>
