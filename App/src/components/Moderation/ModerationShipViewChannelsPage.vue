<template>
        <Channel
            v-if="publicChannel"
            :name="$t('moderation.generalChannel')"
            :channel="publicChannel"
            :contain-threads="true"
        />
        <Channel
            v-if="mushChannel"
            :name="$t('moderation.mushChannel')"
            :channel="mushChannel"
            :contain-threads="false"
        />
        <Channel
            v-for="channel in privateChannels"
            :key="channel.id"
            :name="$t('moderation.privateChannel')"
            :channel="channel"
            :contain-threads="false"
        />
    <button class="action-button" @click="goBack">{{ $t("util.goBack") }}</button>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import ModerationService from "@/services/moderation.service";
import { Message as MessageEntity } from "@/entities/Message";
import { formatModerationDate } from "@/utils/moderation/formatModerationDate";
import Channel  from "../Utils/Channel.vue";
import { Channel as ChannelEntity } from "@/entities/Channel.js";

interface ModerationViewPlayerData {
    mushChannel: ChannelEntity,
    publicChannel: ChannelEntity,
    privateChannels: ChannelEntity[],
    shipId: integer,
}

export default defineComponent({
    name: "ModerationShipViewChannelsPage",
    components: {
        Channel,
    },
    data() : ModerationViewPlayerData {
        return {
            mushChannel: null,
            publicChannel: null,
            privateChannels: [],
            shipId : 0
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

        async loadMushChannel() {
            await ModerationService.getPlayerDaedalusChannelByScope(this.shipId, "mush").then((channel: ChannelEntity) => {
                this.mushChannel = channel;
            }).catch((error) => {
                console.error(error);
            });
        },
        async loadPrivateChannels() {
            this.privateChannels = [];
            await ModerationService.getPrivateChannelsByDaedalus(this.shipId).then((channels: ChannelEntity[]) => {
                channels.forEach((ChannelEntity) => {
                    this.privateChannels.push(ChannelEntity);
                });
            }).catch((error) => {
                console.error(error);
            });
        },
        async loadPublicChannel() {
            await ModerationService.getPlayerDaedalusChannelByScope(this.shipId, "public").then((channel: ChannelEntity) => {
                this.publicChannel = channel;
            }).catch((error) => {
                console.error(error);
            });
        },

        goBack() {
            this.$router.go(-1);
        },

        async loadData() {
            this.shipId = Number(this.$route.params.daedalusId);

            await this.loadPublicChannel();
            await this.loadMushChannel();
            await this.loadPrivateChannels();
        },

        openAllMessages(channel : MessageEntity[])
        {
            channel.forEach((message: MessageEntity) => {
                message.toggleChildren();
            });
        }
    },
    beforeMount() {
        this.loadData();
    },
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
