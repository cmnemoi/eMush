<template>
            <div class="flex-row wrap">
            <label>{{ $t('moderation.filters.startDate') }} :
                <input
                    type="search"
                    v-model="filters.startDate"
                    @change="loadMessage()"
                >
            </label>
            <label>{{ $t('moderation.filters.endDate') }} :
                <input
                    type="search"
                    v-model="filters.endDate"
                    @change="loadMessage()"
                >
            </label>
            <label>{{ $t('moderation.filters.messageAuthor') }} :
                <input
                    type="search"
                    v-model="filters.author"
                    @change="loadMessage()"
                >
            </label>
            <label>{{ $t('moderation.filters.messageContent') }} :
                <input
                    type="search"
                    v-model="filters.messageContent"
                    @change="loadMessage()"
                >
            </label>
            <button
                v-if="containThreads"
                class="action-button"
                @click="openAllMessages(messages)"
            >
                {{ $t('moderation.openAllMessage') }}
            </button>
        </div>
        <div class="messages-container">
            <h2> {{ name }}</h2>
            <div v-if="messages.length > 0">
                <section v-for="(message, id) in messages" :key="id" >
                    <Message
                        :message="message"
                        :is-root="true"
                        :is-replyable="false"
                        :admin-mode = "true"
                    />
                    <button
                        v-if="message.hasChildrenToDisplay()"
                        class="toggle-children"
                        @click="toggleThread(message)"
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
</template>

<script lang="ts">
import { defineComponent } from "vue";
import { Message as MessageEntity } from "@/entities/Message";
import Message from "@/components/Game/Communications/Messages/Message.vue";
import ModerationService from "@/services/moderation.service";
import { Channel } from "@/entities/Channel";
import { formatedDate } from "@/utils/moderation/formatModerationDate";

export default defineComponent ({
    name: "Channel",
    components: {
        Message,
    },
    props: {
        name: {
            type: String,
            required: true
        },
        containThreads: {
            type: Boolean,
            required: true
        },
        channel: {
            type: Channel,
            required: true
        }
    },
    computed:{
    },
    methods: {
        async loadMessage() : Promise<void> {
            const filters = {
                startDate: this.filters.startDate !== '' ? this.filters.startDate : undefined,
                endDate : this.filters.endDate !== '' ? this.filters.endDate : undefined,
                messageContent: this.filters.messageContent !== '' ? this.filters.messageContent : undefined,
                author: this.filters.author !== '' ? this.filters.author : undefined,
            };
            await ModerationService.getChannelMessages(this.channel, filters)
                .then((messages : MessageEntity[]) => {this.messages = messages;});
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
    watch: {
        channel: {
            handler() {
                this.loadMessage();
            },
            immediate: true,
        },
    },
    data() {
        return {
            messages: [],
            filters: {
                startDate : '',
                endDate : formatedDate(1),
                author: '',
                messageContent: '',
                id: 0,
            },
        };
    }
});
</script>

<style lang="scss" scoped>

.messages-container {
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
</style>
