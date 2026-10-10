<template>
    <ProfilePanel class="ship-history" :title="$t('userProfile.shipHistory.trips')">
        <div class="ship-history-cards">
            <Spinner :loading="loading"/>
            <div class="ship-cards">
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
import { ShipHistory } from '@/features/userProfile/models';
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useStore } from 'vuex';
import { useBreakpoint } from '@/utils/breakpoint';

const MOBILE_PAGE_SIZE = 4;
const MEDIUM_PAGE_SIZE = 6;
const LARGE_PAGE_SIZE = 8;

const route = useRoute();
const store = useStore();

const language = computed((): string => store.getters['locale/currentLocale']);
const shipsHistory = computed((): ShipHistory => store.getters['userProfile/shipsHistory']);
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
const pageCount = computed((): integer => Math.ceil(shipsHistory.value.totalItems / pageSize.value));

const loadData = () => store.dispatch('userProfile/loadShipsHistory', {
    userId: route.params.userId as string,
    page: currentPage.value,
    itemsPerPage: pageSize.value,
    language: language.value
});

const paginationClick = (page: integer) => {
    currentPage.value = page;
    loadData();
};

onMounted(() => loadData());
watch(language, () => loadData());
watch(route, () => loadData());
watch(pageSize, () => {
    currentPage.value = 1;
    loadData();
});
</script>

<style lang="scss" scoped>
.ship-history {
    margin-top: 1.5em;
    max-width: 920px;
    align-self: center;

    .ship-history-cards {
        position: relative;
        padding: 1em 0.5em 0;

        .ship-cards {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            justify-content: center;
            align-content: center;
            gap: 1em;
        }

        .ship-cards-pagination {
            display: flex;
            align-items: center;
            padding: 10px;
        }
    }
}
</style>
