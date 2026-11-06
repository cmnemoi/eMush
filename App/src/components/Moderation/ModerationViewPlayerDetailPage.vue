<template>
    <template v-if="player">
        <ModerationActionPopup
            :moderation-dialog-visible="moderationDialogVisible"
            :action="currentAction"
            @close="closeModerationDialog"
            @submit-sanction="applySanction" />

        <SanctionDetailPage
            :is-open="showDetailPopup"
            :moderation-sanction="selectedSanction"
            @close="showDetailPopup = false"
            @update="closeDetailAndUpdate"
        />

        <div class="heading">
            <h2>{{ $t('moderation.reportToAddress') }}</h2>
            <router-link
                :to="{ name: 'ModerationUserListUserPage', params: { userId: player.user.userId } }"
                class="action-button"
            >
                {{ $t('moderation.goToUserProfile') }}
            </router-link>
        </div>
        <Datatable
            :headers='reportFields'
            :row-data="playerReports"
            :pagination="reportPagination"
            @pagination-click="paginationClick"
        >

            <template #header-authorName>
                {{ $t('moderation.table.complainant') }}
            </template>
            <template #row-authorName="report">
                <ModerationActorCell :actor="report.author" />
            </template>

            <template #header-reason>
                {{ $t('moderation.table.reason') }}
            </template>
            <template #row-reason="report">
                {{ $t(`moderation.reason.${report.reason}`) }}
            </template>

            <template #header-message>
                {{ $t('moderation.table.reporterMessage') }}
            </template>
            <template #row-message="report">
                <div class="text">
                    <span>{{ report.message }}</span>
                </div>
            </template>

            <template #header-evidence>
                {{ $t('moderation.table.evidence') }}
            </template>
            <template #row-evidence="report">
                <div class="text">
                    <span>{{ report.sanctionEvidence.message }}</span>
                </div>
            </template>

            <template #header-context>
                {{ $t('moderation.table.context') }}
            </template>
            <template #row-context="report">
                <span>{{ $t(`moderation.context.${report.sanctionEvidence.className}`) }}</span>
                <button class="action-button" @click="goToSanctionEvidence(report)">
                    {{ $t('moderation.report.seeContext') }}
                </button>
            </template>

            <template #header-startDate>
                {{ $t('moderation.table.reportDate') }}
            </template>
            <template #row-startDate="report">
                {{ formatModerationDate(report.startDate, currentLocale, $t) }}
            </template>

            <template #header-actions>
                {{ $t('moderation.table.actions') }}
            </template>
            <template #row-actions="report">
                <ModerationRowActions
                    :sanction="report"
                    sanction-list
                    @detail="showSanctionDetails"
                />
            </template>
        </Datatable>

        <div class="flex-row wrap">
            <Tippy
                tag="button"
                class="action-button"
                @click="openModerationDialog({ key: 'moderation.sanction.quarantine_player', value: 'quarantine_player' })"
                v-if="player.isAlive">
                {{ $t("moderation.sanction.quarantine_player") }}
                <template #content>
                    <h1>{{ $t("moderation.sanction.quarantine_player") }}</h1>
                    <p>{{ $t("moderation.sanction.quarantineDescription") }}</p>
                </template>
            </Tippy>
            <Tippy
                tag="button"
                class="action-button"
                @click="openModerationDialog({ key: 'moderation.sanction.quarantineAndBan', value: 'quarantine_ban' })"
                v-if="player.isAlive">
                {{ $t("moderation.sanction.quarantineAndBan") }}
                <template #content>
                    <h1>{{ $t("moderation.sanction.quarantineAndBan") }}</h1>
                    <p>{{ $t("moderation.sanction.quarantineAndBanDescription") }}</p>
                </template>
            </Tippy>
            <Tippy
                tag="button"
                class="action-button"
                @click="openModerationDialog({ key: 'moderation.sanction.ban_user', value: 'ban_user' })">
                {{ $t("moderation.sanction.ban_user") }}
                <template #content>
                    <h1>{{ $t("moderation.sanction.ban_user") }}</h1>
                    <p>{{ $t("moderation.sanction.banDescription") }}</p>
                </template>
            </Tippy>
            <Tippy
                tag="button"
                class="action-button"
                @click="openModerationDialog({ key: 'moderation.sanction.warning', value: 'warning' })">
                {{ $t("moderation.sanction.warning") }}
                <template #content>
                    <h1>{{ $t("moderation.sanction.warning") }}</h1>
                    <p>{{ $t("moderation.sanction.warningDescription") }}</p>
                </template>
            </Tippy>
            <button class="action-button router-button">
                <router-link :to="{ name: 'ModerationViewPlayerUserPage', params: {'userId': player.user.userId} }">{{ $t("moderation.goToUserProfile") }}</router-link>
            </button>
            <button class="action-button router-button">
                <router-link :to="{ name: 'ModerationShipView', params: { daedalusId : player.daedalusId } }">{{ $t('moderation.playerShipView') }}</router-link>
            </button>
            <Tippy tag="button" class="action-button" @click="loadData()">
                {{ $t('moderation.reloadData') }}
                <template #content>
                    <h1>{{ $t("moderation.reloadData") }}</h1>
                    <p>{{ $t("moderation.reloadDataDescription") }}</p>
                </template>
            </Tippy>
        </div>

        <span>{{ player.character.characterValue }} - {{ $t('moderation.player.playedBy') }} {{ player.user.username }}  - {{ player.isMush ? $t('moderation.player.mush') : $t('moderation.player.human') }} - {{ player.isAlive ? $t('moderation.player.alive') : $t('moderation.player.dead') }} - {{ player.user.isBanned ? $t('moderation.player.banned') : $t('moderation.player.notBanned') }} - {{ player.user.isInGame ? $t('moderation.player.inGame') : $t('moderation.player.notInGame') }}</span>
        <div class="flex-row wrap">
            <label>{{ $t('moderation.filters.day') }} :
                <input
                    type="search"
                    v-model="filters.logs.day"
                    @change="loadLogs(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.cycle') }} :
                <input
                    type="search"
                    v-model="filters.logs.cycle"
                    @change="loadLogs(player)"
                >
            </label>
            <Tippy tag="label">{{ $t('moderation.filters.logContent') }} :
                <input
                    type="search"
                    v-model="filters.logs.content"
                    @change="loadLogs(player)"
                >
                <template #content>
                    <h1>{{ $t("moderation.filters.logContent") }}</h1>
                    <p>{{ $t("moderation.filters.logContentDescription") }}</p>
                </template>
            </Tippy>
            <Tippy tag="label">{{ $t('moderation.filters.room') }} :
                <input
                    type="search"
                    v-model="filters.logs.room"
                    @change="loadLogs(player)"
                >
                <template #content>
                    <h1>{{ $t("moderation.filters.room") }}</h1>
                    <p>{{ $t("moderation.filters.roomDescription") }}</p>
                </template>
            </Tippy>
        </div>
        <div class="logs-container" ref="logsContainer">
            <h2>{{ $t('moderation.logs') }}</h2>
            <div class="logs" v-if="playerLogs">
                <section v-for="(cycleRoomLog, id) in playerLogs.slice().reverse()" :key="id">
                    <div class="banner cycle-banner">
                        <span>{{ $t('game.communications.day') }} {{ cycleRoomLog.day }} {{ $t('game.communications.cycle') }}  {{cycleRoomLog.cycle }}</span>
                    </div>
                    <div class="cycle-events">
                        <Log v-for="(roomLog, roomLogId) in cycleRoomLog.roomLogs" :key="roomLogId" :room-log="roomLog" />
                    </div>
                </section>
            </div>
            <span v-else>{{ $t('moderation.nothingToDisplay') }}</span>
        </div>
        <label>
            <input
                type="checkbox"
                id="checkbox"
                v-model="ignoreNoise"
                @change="loadLogs(player)"/>
            {{ $t('moderation.ignoreNoise') }}
        </label>
        <div class="flex-row wrap">
            <label>{{ $t('moderation.filters.startDate') }} :
                <input
                    type="search"
                    v-model="filters.generalChannel.startDate"
                    @change="loadPublicChannelMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.endDate') }} :
                <input
                    type="search"
                    v-model="filters.generalChannel.endDate"
                    @change="loadPublicChannelMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.messageAuthor') }} :
                <input
                    type="search"
                    v-model="filters.generalChannel.author"
                    @change="loadPublicChannelMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.messageContent') }} :
                <input
                    type="search"
                    v-model="filters.generalChannel.messageContent"
                    @change="loadPublicChannelMessages(player)"
                >
            </label>
            <button
                class="action-button"
                @click="openAllMessages(this.publicChannelMessages)"
            >
                {{ $t('moderation.openAllMessage') }}
            </button>
        </div>
        <div class="messages-container">
            <h2> {{ $t('moderation.generalChannel') }}</h2>
            <div v-if="publicChannelMessages.length > 0">
                <section v-for="(message, id) in publicChannelMessages" :key="id" >
                    <Message
                        :message="message"
                        :is-root="true"
                        :is-replyable="false"
                        :admin-mode = "true"
                    />
                    <button
                        v-if="message.hasChildrenToDisplay()"
                        class="toggle-children"
                        @click="toggleChildrenAndScroll(message)"
                    >
                        {{ ($t(message.isOpen === false ? 'game.communications.showMessageChildren' : 'game.communications.hideMessageChildren', { count: message.getAdditionalChildrenCount() })) }}
                    </button>
                    <Message
                        v-for="(child, childId) in message.getChildren()"
                        ref="children"
                        :key="childId"
                        :message="child"
                        :is-replyable="false"
                        :admin-mode = "true"
                        :is-root="false"
                    />
                </section>
            </div>
            <span v-else>{{ $t('moderation.nothingToDisplay') }}</span>
        </div>
        <div class="flex-row wrap">
            <label>{{ $t('moderation.filters.startDate') }} :
                <input
                    type="search"
                    v-model="filters.mushChannel.startDate"
                    @change="loadMushChannelMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.endDate') }} :
                <input
                    type="search"
                    v-model="filters.mushChannel.endDate"
                    @change="loadMushChannelMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.messageAuthor') }} :
                <input
                    type="search"
                    v-model="filters.mushChannel.author"
                    @change="loadMushChannelMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.messageContent') }} :
                <input
                    type="search"
                    v-model="filters.mushChannel.messageContent"
                    @change="loadMushChannelMessages(player)"
                >
            </label>
        </div>
        <div class="messages-container">
            <h2>{{ $t('moderation.mushChannel') }}</h2>
            <div v-if="mushChannelMessages.length > 0">
                <section v-for="(message, id) in mushChannelMessages" :key="id">
                    <Message
                        :message="message"
                        :is-root="true"
                        :is-replyable="false"
                        :admin-mode = "true"
                    />
                </section>
            </div>
            <span v-else>{{ $t('moderation.nothingToDisplay') }}</span>
        </div>
        <div class="flex-row" v-if="privateChannels.length > 0">
            <label>{{ $t('moderation.filters.startDate') }} :
                <input
                    type="search"
                    v-model="filters.privateChannel.startDate"
                    @change="loadPrivateChannelsMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.endDate') }} :
                <input
                    type="search"
                    v-model="filters.privateChannel.endDate"
                    @change="loadPrivateChannelsMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.messageAuthor') }} :
                <input
                    type="search"
                    v-model="filters.privateChannel.author"
                    @change="loadPrivateChannelsMessages(player)"
                >
            </label>
            <label>{{ $t('moderation.filters.messageContent') }} :
                <input
                    type="search"
                    v-model="filters.privateChannel.messageContent"
                    @change="loadPrivateChannelsMessages(player)"
                >
            </label>
        </div>
        <div v-for="(channel, id) in privateChannels" :key="id" class="messages-container">
            <h2>{{ $t('moderation.privateChannel') }} {{ channel.id }} :</h2>
            <div v-if="channel.messages.length > 0">
                <section v-for="(message, messageId) in channel.messages" :key="messageId">
                    <Message
                        :message="message"
                        :is-root="true"
                        :is-replyable="false"
                        :admin-mode = "true"
                    />
                </section>
            </div>
            <span v-else>{{ $t('moderation.nothingToDisplay') }}</span>
        </div>
    </template>
    <button class="action-button" @click="goBack">{{ $t("util.goBack") }}</button>
</template>

<script lang="ts">
import Log from "@/components/Game/Communications/Messages/Log.vue";
import Message from "@/components/Game/Communications/Messages/Message.vue";
import { ModerationViewPlayer } from "@/entities/ModerationViewPlayer";
import { defineComponent } from "vue";
import ModerationService from "@/services/moderation.service";
import { Message as MessageEntity } from "@/entities/Message";
import ModerationActionPopup from "@/components/Moderation/ModerationActionPopup.vue";
import Datatable from "@/components/Utils/Datatable/Datatable.vue";
import qs from "qs";
import ApiService from "@/services/api.service";
import urlJoin from "url-join";
import SanctionDetailPage from "@/components/Moderation/SanctionDetailPage.vue";
import ModerationActorCell from "@/components/Moderation/ModerationDatatable/ModerationActorCell.vue";
import ModerationRowActions from "@/components/Moderation/ModerationDatatable/ModerationRowActions.vue";
import { ModerationSanction } from "@/entities/ModerationSanction";
import { ModerationChannel } from "@/entities/ModerationChannel";
import { RoomLog } from "@/entities/RoomLog";
import { formatModerationDate } from "@/utils/moderation/formatModerationDate";
import { goToClosedShip } from "@/utils/moderation/sanctionEvidenceNavigation";

interface PrivateChannel {
    id: number,
    messages: MessageEntity[],
}

interface ModerationViewPlayerData {
    filters: {
        logs: {
            content: string,
            day: integer | null,
            cycle: integer | null,
            room: string,
        },
        generalChannel: {
            author: string,
            messageContent: string,
            startDate: string,
            endDate: string,
        },
        mushChannel: {
            author: string,
            messageContent: string,
            startDate: string,
            endDate: string,
        },
        privateChannel: {
            author: string,
            messageContent: string,
            startDate: string,
            endDate: string,
        }
    },
    mushChannelMessages: MessageEntity[],
    publicChannelMessages: MessageEntity[],
    player: ModerationViewPlayer | null,
    playerLogs: { day: number, cycle: number, roomLogs: RoomLog[] }[] | null,
    privateChannels: PrivateChannel[],
    errors: {[key: string]: string[]},
    moderationDialogVisible: boolean,
    currentAction: { key: string, value: string },
    showDetailPopup: boolean,
    selectedSanction: ModerationSanction,
    ignoreNoise : boolean,
}

export default defineComponent({
    name: "ModerationViewPlayerDetail",
    components: {
        ModerationActorCell,
        ModerationRowActions: ModerationRowActions,
        SanctionDetailPage,
        Datatable,
        Log,
        Message,
        ModerationActionPopup
    },
    data() : ModerationViewPlayerData {
        return {
            filters: {
                logs: {
                    content: "",
                    day: null,
                    cycle: null,
                    room: ""
                },
                generalChannel: {
                    author: "",
                    messageContent: "",
                    startDate: "",
                    endDate: new Date().toISOString()
                },
                mushChannel: {
                    author: "",
                    messageContent: "",
                    startDate: "",
                    endDate: new Date().toISOString()
                },
                privateChannel: {
                    author: "",
                    messageContent: "",
                    startDate: "",
                    endDate: new Date().toISOString()
                }
            },
            mushChannelMessages: [],
            publicChannelMessages: [],
            player: null,
            playerLogs: null,
            privateChannels: [],
            errors: {},
            moderationDialogVisible: false,
            currentAction: { key: "", value: "" },
            playerReports: [],
            reportPagination: {
                currentPage: 1,
                pageSize: 5,
                totalItem: 1,
                totalPage: 1
            },
            reportFields: [
                {
                    key: 'authorName',
                    name: 'moderation.table.complainant',
                    slot:true,
                    sortable: true
                },
                {
                    key: 'startDate',
                    name: 'moderation.table.reportDate',
                    slot: true,
                    sortable: true
                },
                {
                    key: 'reason',
                    name: 'moderation.table.reason',
                    slot: true,
                    sortable: true
                },
                {
                    key: 'message',
                    name: 'moderation.table.reporterMessage',
                    slot: true,
                    sortable: false
                },
                {
                    key: 'evidence',
                    name: 'moderation.table.evidence',
                    slot: true,
                    sortable: false
                },
                {
                    key: 'context',
                    name: 'moderation.table.context',
                    slot: true,
                    sortable: false
                },
                {
                    key: 'actions',
                    name: 'moderation.table.actions',
                    sortable: false,
                    slot: true
                }
            ],
            showDetailPopup: false,
            selectedSanction: new ModerationSanction(),
            ignoreNoise : true
        };
    },
    computed: {
        currentLocale() {
            return this.$i18n.locale;
        }
    },
    emits: ['close'],
    methods: {
        formatModerationDate,
        openModerationDialog(moderationAction: { key: string, value: string }) {
            this.currentAction = moderationAction;
            this.moderationDialogVisible = true;
        },
        closeModerationDialog() {
            this.moderationDialogVisible = false;
        },
        showSanctionDetails(sanction: ModerationSanction) {
            this.selectedSanction = sanction;
            this.showDetailPopup = true;
        },
        applySanction(params: URLSearchParams) {
            if (this.player === null) {
                return;
            }

            ModerationService.applySanctionToPlayer(this.player, this.currentAction.value, params)
                .then(() => {
                    this.loadData();
                })
                .catch((error) => {
                    console.error(error);
                });

            this.moderationDialogVisible = false;
        },
        closeDetailAndUpdate() {
            this.showDetailPopup = false;
            this.loadData();
        },
        async loadLogs(player: ModerationViewPlayer) {
            if (this.filters.logs.day === null) {
                this.filters.logs.day = player.daedalusDay;
            }
            if (this.filters.logs.cycle === null) {
                this.filters.logs.cycle = player.daedalusCycle;
            }
            await ModerationService.getLogs(this.filters.logs.day, this.filters.logs.cycle, player.id, this.filters.logs.content, this.filters.logs.room, undefined, this.ignoreNoise)
                .then((response) => {
                    this.playerLogs = response.data;
                })
                .catch((error) => {
                    console.error(error);
                });
        },
        async loadMushChannelMessages(player: ModerationViewPlayer) {
            this.mushChannelMessages = [];
            const mushChannel = await ModerationService.getPlayerDaedalusChannelByScope(player, "mush").then((channel: ModerationChannel) => {
                return channel;
            }).catch((error) => {
                console.error(error);
            });

            if (mushChannel) {
                await ModerationService.getChannelMessages(mushChannel, this.filters.mushChannel)
                    .then((response) => {
                        this.mushChannelMessages = response;
                    })
                    .catch((error) => {
                        console.error(error);
                    });
            }
        },
        async loadPrivateChannelsMessages(player: ModerationViewPlayer) {
            this.privateChannels = [];
            await ModerationService.getPlayerPrivateChannels(player).then((channels: ModerationChannel[]) => {
                channels.forEach((channel) => {
                    ModerationService.getChannelMessages(channel, this.filters.privateChannel)
                        .then((response) => {
                            this.privateChannels.push({ id: channel.id, messages: response });
                        })
                        .catch((error) => {
                            console.error(error);
                        });
                });
            }).catch((error) => {
                console.error(error);
            });
        },
        async loadPublicChannelMessages(player: ModerationViewPlayer) {
            this.publicChannelMessages = [];
            const publicChannel = await ModerationService.getPlayerDaedalusChannelByScope(player, "public").then((channel: ModerationChannel) => {
                return channel;
            }).catch((error) => {
                console.error(error);
            });

            if (publicChannel) {
                await ModerationService.getChannelMessages(publicChannel, this.filters.generalChannel)
                    .then((response) => {
                        this.publicChannelMessages = response;
                    })
                    .catch((error) => {
                        console.error(error);
                    });
            }
        },
        async loadPlayerReports() {
            const params: { header: Record<string, string>; params: Record<string, unknown>; paramsSerializer: typeof qs.stringify } = {
                header: {
                    'accept': 'application/ld+json'
                },
                params: {},
                paramsSerializer: qs.stringify
            };
            params.params['moderationAction'] = 'report';
            params.params['user.userId'] = this.player.user.userId;

            if (this.reportPagination.currentPage) {
                params.params['page'] = this.reportPagination.currentPage;
            }
            if (this.reportPagination.pageSize) {
                params.params['itemsPerPage'] = this.reportPagination.pageSize;
            }

            ApiService.get(urlJoin(import.meta.env.VITE_APP_API_URL, 'moderation_sanctions'), params)
                .then((result) => {
                    return result.data;
                })
                .then((remoteRowData: { 'hydra:member': object[]; 'hydra:totalItems': number }) => {
                    this.playerReports = remoteRowData['hydra:member'].map((reportData: object) => {
                        return (new ModerationSanction()).load(reportData);
                    });
                    this.reportPagination.totalItem = remoteRowData['hydra:totalItems'];
                    this.reportPagination.totalPage = this.reportPagination.totalItem / this.reportPagination.pageSize;
                });
        },
        goBack() {
            this.$router.go(-1);
        },
        async loadData() {
            await ModerationService.getModerationViewPlayer(Number(this.$route.params.playerId))
                .then((response) => {
                    this.player = new ModerationViewPlayer().load(response.data);
                    this.setupAuthorFilters();
                    this.setupStartDateFilters();
                })
                .catch((error) => {
                    console.error(error);
                });
            if (this.player) {
                await this.loadLogs(this.player);
                await this.loadPublicChannelMessages(this.player);
                await this.loadMushChannelMessages(this.player);
                await this.loadPrivateChannelsMessages(this.player);
                await this.loadPlayerReports();
            }
        },
        getDateMinusOneDay(date: Date) {
            const newDate = new Date(date);
            newDate.setDate(newDate.getDate() - 1);
            return newDate;
        },
        setupAuthorFilters() {
            this.generalChannelAuthorFilter = this.player?.character?.key || "";
            this.mushChannelAuthorFilter = this.player?.character?.key || "";
            this.privateChannelAuthorFilter = this.player?.character?.key || "";
        },
        setupStartDateFilters() {
            if (this.player?.cycleStartedAt) {
                this.mushChannelStartDateFilter = this.getDateMinusOneDay(this.player.cycleStartedAt).toISOString();
                this.generalChannelStartDateFilter = this.getDateMinusOneDay(this.player.cycleStartedAt).toISOString();
                this.privateChannelStartDateFilter = this.getDateMinusOneDay(this.player.cycleStartedAt).toISOString();
            }
        },
        paginationClick(page: number) {
            this.reportPagination.currentPage = page;
            this.loadData();
        },
        async goToSanctionEvidence(sanction: ModerationSanction)
        {
            const sanctionEvidence = sanction.sanctionEvidence;
            const evidenceClass = sanctionEvidence.className;

            if (
                evidenceClass === 'message'
                || evidenceClass === 'roomLog'
                || evidenceClass === 'commanderMission'
                || evidenceClass === 'comManagerAnnouncement'
            ) {
                const startDate = new Date(sanctionEvidence.date.getTime() - 30*60000).toISOString();
                const endDate = new Date(sanctionEvidence.date.getTime() + 30*60000).toISOString();

                this.filters.logs.cycle = sanctionEvidence.cycle;
                this.filters.logs.day = sanctionEvidence.day;
                this.filters.privateChannel.startDate = startDate;
                this.filters.privateChannel.endDate = endDate;
                this.filters.mushChannel.startDate = startDate;
                this.filters.mushChannel.endDate = endDate;
                this.filters.generalChannel.startDate = startDate;
                this.filters.generalChannel.endDate = endDate;

                await Promise.all([
                    this.loadLogs(this.player),
                    this.loadPublicChannelMessages(this.player),
                    this.loadMushChannelMessages(this.player),
                    this.loadPrivateChannelsMessages(this.player)
                ]);

                this.$nextTick(() => {
                    const logsContainer = this.$refs.logsContainer as HTMLElement;
                    if (logsContainer) {
                        logsContainer.scrollIntoView({ behavior: 'smooth' });
                    }
                });

            } else if (evidenceClass === 'closedPlayer') {
                await goToClosedShip(sanctionEvidence.id);
            }
        },
        async openAllMessages(messages: MessageEntity[]): Promise<void> {
            const closedThreads = messages.filter((message: MessageEntity) => {
                return message.hasChildrenToDisplay() && !message.isOpen;
            });
            await Promise.all(closedThreads.map((message: MessageEntity) => this.toggleThread(message)));
        },
        toggleThread: async function (message: MessageEntity): Promise<void> {
            if (message.isOpen === false)
            {
                await ModerationService.reloadMessageWithAllChildren(message);
            }
            message.toggleChildren();
        },
        toggleChildrenAndScroll: async function (message: MessageEntity): Promise<void> {
            await this.toggleThread(message);

            if (message.isOpen === false) {
                return;
            }

            this.$nextTick(() => {
                const firstUnreadChild = message.getFirstUnreadChild();
                const lastChild = message.getLastChild();
                const childrenComponents = (this.$refs.children ?? []) as Array<InstanceType<typeof Message>>;
                if (firstUnreadChild) {  // Scroll to the first unread message if there is one
                    const firstUnreadComponent = childrenComponents.find((component: InstanceType<typeof Message>) => {
                        return component.message.id === firstUnreadChild.id;
                    });
                    firstUnreadComponent?.scrollIntoView();
                } else if (lastChild) { // Scroll to the last message otherwise
                    const lastChildComponent = childrenComponents.find((component: InstanceType<typeof Message>) => {
                        return component.message.id === lastChild.id;
                    });
                    lastChildComponent?.scrollIntoView();
                }
            });
        },
    },
    beforeMount() {
        this.loadData();
    }
});
</script>

<style lang="scss" scoped>
.heading {
    display: flex;
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.action-button {
    width: 300px;
    margin: 0.2rem;

    @include button-style();
}

:deep(th), :deep(td) {
    text-align: center !important;

    .action-button {
        width: 100%;
    }

    .text {
        min-width: 200px;
        text-align: left !important;
        font-style: italic;
    }
}

.logs-container, .messages-container {
    position: relative;
    width: 100%;
    height: 436px;
    overflow: auto;
    resize: vertical;
    margin: 1em 0;
    padding: 1.2em;
    background: rgba(194, 243, 252, 1);
    color: $deepBlue;

    @extend %game-scrollbar;

    h2 { margin-top: 0; }


    /* Duplicated styles from TabContainer component */
    :deep(.unit) {
        padding: 5px 0;
    }

    :deep(.banner) {
        flex-direction: row;
        align-items: center;
        justify-content: center;
        min-height: 24px;
        border-radius: 3px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        background: $lightCyan;

        span {
            flex: 1;
            text-align: center;
            font-size: .92em;
        }

        .expand {
            align-self: center;
            padding: 2px;
        }

        img { vertical-align: middle; }
    }

    :deep(.timestamp) {
        text-align: end;
        padding-top: 0.2em;
        font-size: 0.85em;
        letter-spacing: 0.03em;
        font-style: italic;
        font-variant: initial;
        opacity: 0.65;
        float: right;
    }
}

.router-button a {
    text-decoration: none;
    color: white;
}
</style>
