<template>
    <TabContainer id="discussion-tab" :channel="channel" :new-message-allowed = "newMessagesAllowed">
        <section v-for="(message, messageId) in messages" :key="messageId" class="unit">
            <Message
                :message="message"
                :is-root="true"
                :is-replyable="true"
                @reply="replyTo(message)"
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
                :key="childId"
                ref="children"
                :message="child"
                :is-replyable="true"
                @reply="replyTo(message)"
                :is-root="false"
            />
            <MessageInput v-if="messageToReply === message && newMessagesAllowed" :channel="channel" :parent="message" />
        </section>
    </TabContainer>
</template>

<script lang="ts">
import { mapActions, mapGetters } from "vuex";
import { Channel } from "@/entities/Channel";
import MessageInput from "@/components/Game/Communications/Messages/MessageInput.vue";
import TabContainer from "@/components/Game/Communications/TabContainer.vue";
import { defineComponent } from "vue";
import { Message as MessageEntity } from "@/entities/Message";
import Message from "@/components/Game/Communications/Messages/Message.vue";
import CommunicationService from "@/services/communication.service";

interface DiscussionTabState {
    messageToReply: MessageEntity | null
}

export default defineComponent ({
    name: "DiscussionTab",
    components: {
        Message,
        MessageInput,
        TabContainer
    },
    props: {
        channel: Channel
    },
    data: ():DiscussionTabState => {
        return {
            messageToReply: null
        };
    },
    computed: {
        ...mapGetters('communication', [
            'messages'
        ]),
        newMessagesAllowed(): boolean | undefined
        {
            return this.channel?.newMessageAllowed;
        }
    },
    methods: {
        replyTo: function (message: MessageEntity): void {
            if (this.messageToReply === message) {
                this.messageToReply = null;
            } else {
                this.messageToReply = message;
            }
        },
        toggleChildrenAndScroll: async function (message: MessageEntity): Promise<void> {
            if (message.isOpen === false)
        {
            await CommunicationService.reloadMessageWithAllChildren(message);
        }
            message.toggleChildren();
            if (message.isOpen === false) {
                return;
            }

            this.$nextTick(() => {
                const firstUnreadChild = message.getFirstUnreadChild();
                const lastChild = message.getLastChild();
                const childrenComponents = this.$refs.children as Array<InstanceType<typeof Message>>;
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
        ...mapActions('communication', [
            'loadMessages'
        ])
    }
});
</script>

<style lang="scss" scoped>

#discussion-tab {
    .unit {
        border-bottom: 1px solid rgb(170, 212, 229);

        .chat-input { margin: 5px 0 2px 50px !important; padding: 0 !important; }
    }

    .toggle-children {
        text-align: left;
        color: $deepGreen;
        font-size: .9em;
        cursor: pointer;
        text-decoration: underline;
    }
}

</style>
