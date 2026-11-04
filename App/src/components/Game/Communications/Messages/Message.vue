<template>
    <ModerationActionPopup
        :moderation-dialog-visible="moderationDialogVisible"
        :action="{ key: 'moderation.sanction.delete_message', value: 'delete_message' }"
        @close="closeModerationDialog"
        @submit-sanction="deleteMessage"
    />
    <ReportPopup
        :report-dialog-visible="reportPopupVisible"
        :select-player="true"
        @close=closeReportDialog
        @submit-report=submitComplaint
    />
    <div
        v-if="isRoot && !isSystemMessage"
        ref="messageElement"
        class="message main-message"
        :class="{moderation: isModerationMessage, neron: isNeronMessage, ghost: isGhostMessage}"
        @click="$emit('reply')"
        @mouseover="read(message);mouseOver = true"
        @mouseleave="mouseOver = false"
    >
        <div class="character-body">
            <img :src="characterPortrait" alt="Character image">
        </div>
        <p :class="['text', { unread: message.isUnread, read: !message.isUnread }]">
            <span class="author">{{ message.character.name }} :</span><span v-html="formattedMessage" />
            <span class="timestamp">{{ message.date }}</span>
        </p>
        <div class="actions" @click.stop>
            <ActionButtons
                v-if="mouseOver"
                :actions="actions"
                @reply="$emit('reply')"
                @favorite="favorite(message)"
                @unfavorite="unfavorite(message)"
                @report=openReportDialog
                @delete="openModerationDialog()"
            />
        </div>
    </div>
    <div
        v-if="isRoot && isSystemMessage"
        ref="messageElement"
        class="log"
        @click="$emit('reply')"
        @mouseover="read(message)"
    >
        <p :class="['text', { unread: message.isUnread }]">
            <span v-html="formattedMessage" />
            <span class="timestamp">{{ message.date }}</span>
        </p>
    </div>
    <div
        v-else-if="!isRoot"
        ref="messageElement"
        class="message child-message"
        :class="{hidden: isHidden, moderation: isModerationMessage, ghost: isGhostMessage}"
        @click="$emit('reply')"
        @mouseover="read(message);mouseOver = true"
        @mouseleave="mouseOver = false"
    >
        <p :class="['text', { unread: message.isUnread }]">
            <img class="character-head" :src="characterPortrait" alt="Character portrait">
            <span class="author">{{ message.character.name }} :</span><span v-html="formattedMessage" />
            <span class="timestamp">{{ message.date }}</span>
        </p>
        <div class="actions" @click.stop>
            <ActionButtons
                v-if="mouseOver"
                :actions="actions"
                @reply="$emit('reply')"
                @favorite="favorite(message)"
                @unfavorite="unfavorite(message)"
                @report=openReportDialog
                @delete="openModerationDialog()"
            />
        </div>
    </div>
</template>

<script setup lang="ts">
import ActionButtons from "@/components/Game/Communications/ActionButtons.vue";
import ModerationActionPopup from "@/components/Moderation/ModerationActionPopup.vue";
import ReportPopup from "@/components/Moderation/ReportPopup.vue";
import { Message } from "@/entities/Message";
import { CharacterEnum, characterEnum } from "@/enums/character";
import ModerationService from "@/services/moderation.service";
import { formatText } from "@/utils/formatText";
import { formatRandomElements } from "@/utils/formatRandomElements";
import { computed, ref } from "vue";
import { useI18n } from "vue-i18n";
import { useStore } from "vuex";
import { useReportHandlers } from "@/utils/moderation/useReportHandlers";

const props = withDefaults(defineProps<{
    message: Message,
    isRoot: boolean,
    isReplyable?: boolean,
    adminMode?: boolean
}>(), {
    isRoot: false,
    isReplyable: false,
    adminMode: false
});

defineEmits<{ click: [],  report: [], reply: [] }>();

const store = useStore();
const { t } = useI18n();
const messageElement = ref<HTMLElement | null>(null);
const mouseOver = ref(false);

const channel = computed(() => store.getters['communication/currentChannel']);
const player = computed(() => store.getters['player/player']);

// Message characteristic
const characterPortrait = computed((): string | null => {
    if (props.message.character.key !== null) {
        const images = characterEnum[props.message.character.key];
        return props.isRoot ? images.body : images.head;
    }
    return null;
});
const formattedMessage = computed((): string => {
    return formatRandomElements(formatText(props.message.message.toString()), t);
});
const isNeronMessage = computed((): boolean => {
    return props.message.character.key === CharacterEnum.NERON;
});
const isModerationMessage = computed((): boolean => {
    return props.message.isModeration;
});
const isGhostMessage = computed((): boolean => {
    return props.message.isGhost;
});
const isSystemMessage = computed((): boolean => {
    return props.message.character.key === null;
});
const isHidden = computed((): boolean => {
    return props.message.isHidden;
});
const isPlayerAlive = computed((): boolean => {
    if (!player.value) {
        return false;
    }
    return !['finished'].includes(player.value.gameStatus);
});
const actions = computed((): Array<string> => {
    const actions = [];
    if (isPlayerAlive.value) {
        if (channel.value.supportsReplies()) {
            actions.push('reply');
        }
        if (channel.value.supportsFavorite()) {
            channel.value.isFavorite() ? actions.push('unfavorite') : actions.push('favorite');
        }
    }
    if (props.adminMode) {
        actions.push('delete');
    }

    actions.push('report');
    return actions;
});

// Mark as read
const read = async (message: Message): Promise<void> => {
    if (props.adminMode) return;

    if (!message.isUnread) {
        return;
    }

    await store.dispatch('communication/acquireReadMessageMutex');

    try {
        if (message.isUnread) {
            await store.dispatch('communication/readMessage', message);
        }
    } finally {
        await store.dispatch('communication/releaseReadMessageMutex');
    }
};

// Favorite
const favorite = async (message: Message): Promise<void> => {
    await store.dispatch('communication/favoriteMessage', message);
};
const unfavorite = async (message: Message): Promise<void> => {
    await store.dispatch('communication/unfavoriteMessage', message);
};

// Moderation
const moderationDialogVisible = ref(false);
const deleteMessage = (params: URLSearchParams): void => {
    if (props.message.id === null) {
        return;
    }
    ModerationService.deleteMessage(props.message.id, params);
    moderationDialogVisible.value = false;
};
const openModerationDialog = (): void => {
    moderationDialogVisible.value = true;
};
const closeModerationDialog = (): void => {
    moderationDialogVisible.value = false;
};

// Report
const { visible: reportPopupVisible, open: openReportDialogWith, close: closeReportDialog, submit: submitComplaint } = useReportHandlers();
const openReportDialog = (): void => {
    store.dispatch('moderation/loadReportablePlayers');
    openReportDialogWith(async (params) => {
        await store.dispatch('moderation/reportMessage', { messageId: props.message.id, params });
    });
};

defineExpose({
    message: computed(() => props.message),
    scrollIntoView: () => {
        const element = messageElement.value as HTMLElement;
        // scrollIntoView() might take a `container: 'nearest'` options later, but it is not yet widely supported
        // https://developer.mozilla.org/en-US/docs/Web/API/Element/scrollIntoView#browser_compatibility
        // Without it the method scrolls every scrollable, so we need to scroll the main window back
        const { scrollX, scrollY } = window;
        element.scrollIntoView({ behavior: 'smooth', block: 'start' });
        window.scroll(scrollX, scrollY);
    }
});
</script>

<style lang="scss" scoped>

.log {
    position: relative;
    padding: 4px 5px;
    margin: 1px 0;
    border-bottom: 1px solid rgb(170, 212, 229);

    p {
        margin: 0;
        font-size: .95em;
    }
}

.message {
    position: relative;
    align-items: flex-start;
    flex-direction: row;

    .actions { flex-direction: row; }
}

.character-body {
    align-items: flex-start;
    justify-content: flex-start;
    min-width: 36px;
    margin-top: 4px;
    padding: 6px 2px;
}

.author {
    color: $blue;
    font-weight: 700;
    font-variant: small-caps;
    padding-right: 0.25em;
}

.text {
    position: relative;
    flex: 1;
    margin: 3px 0;
    padding: 4px 6px;
    border-radius: 3px;
    background: white;
    word-break: break-word;

    :deep(em) {
        color: $red;
    }

    :deep(a) {
        color: $deepGreen;

        &:hover {
            color: $green;
        }
    }

    &.read {
        border-left: 2px solid transparent;
        transition: 0.1s ease-in-out border-left;
    }

    &.unread { // unread messages styling
        border-left: 2px solid #ea9104;
        transition: none;

        &::after {
            content: "";
            position: absolute;
            top: 0;
            bottom: 0;
            left: -6px;
            min-height: 11px;
            width: 11px;
            background: transparent url('/src/assets/images/comms/thinklinked.png') center no-repeat;
        }
    }
}

.main-message {
    .text {
        min-height: 52px;

        &::before { //Bubble triangle*/
            $size: 8px;

            content: "";
            position: absolute;
            top: 4px;
            left: -$size;
            width: 0;
            height: 0;
            border-top: $size solid transparent;
            border-bottom: $size solid transparent;
            border-right: $size solid white;
        }

        &.unread {
            &::before {
                border-right-color: #ea9104;
            }
        }
    }
}

.child-message {
    margin-left: 50px;

    .character-head {
        margin-right: 3px;
    }

    .text {
        margin-top: 10px;
    }

    .text::before { //Bubble triangle
        $size: 8px;

        content: "";
        position: absolute;
        top: -$size;
        left: 4px;
        width: 0;
        height: 0;
        border-left: $size solid transparent;
        border-right: $size solid transparent;
        border-bottom: $size solid white;
    }

    /* MESSAGES LINKTREE */

    --border-radius: 5px;

    &::before, &::after {
        content: "";
        pointer-events: none;
        position: absolute;
        bottom: calc(-4px - var(--border-radius));
        left: -36px;
        width: calc(28px + var(--border-radius));
        border: 1px solid #aad4e5;
        border-right-width: 0;
        border-radius: var(--border-radius);
    }

    &::before {
        top: calc(0px - var(--border-radius));
        height: calc(26px + var(--border-radius));
        border-top-width: 0;
        clip-path:
            polygon(
                    0 var(--border-radius),
                    calc(100% - var(--border-radius)) var(--border-radius),
                    calc(100% - var(--border-radius)) 100%,
                    0 100%
            );
    }

    /*&:not(:last-of-type)::after {*/
    &::after {
        top: 25px;
        border-bottom-width: 0;
        clip-path:
            polygon(
                    0 0,
                    calc(100% - var(--border-radius)) 0,
                    calc(100% - var(--border-radius)) calc(100% - var(--border-radius)),
                    0 calc(100% - var(--border-radius))
            );
    }

    &:last-of-type::after { content: none; }
}

.hidden {
    display: none;
}

.neron { // Neron messages styling

    .character-body {
        position: absolute;
        top: 0;
        left: 0;
        z-index: 2;
        margin: 4px 6px;
    }

    .author {
        color: inherit;
    }

    .text {
        background: #74cbf3;
        font-variant: small-caps;
    }

    &.main-message {
        .text {
            padding-left: 52px;
            &::before { content: none; } // removes the bubble triangle
        }
    }

    &.child-message {
        .text::before {
            border-color: #74cbf3;
        }
    }
}

.moderation { // Moderation messages styling

    .character-body {
        position: absolute;
        top: 0;
        left: 0;
        z-index: 2;
        margin: 4px 6px;
    }

    .author {
        color: inherit;
    }

    .text {
        background: #f37474;
        font-variant: small-caps;
    }

    &.main-message {
        .text {
            padding-left: 52px;
            &::before { content: none; } // removes the bubble triangle
        }
    }

    &.child-message {
        .text::before {
            border-color: #f37474;
        }
    }
}

.ghost { // Ghost messages styling

    .character-body {
        position: absolute;
        top: 0;
        left: 0;
        z-index: 2;
        margin: 4px 6px;
    }

    .author {
        color:#8d0505;
    }

    .text {
        //background: #613996;
        color:#580909;
        font-variant: small-caps;
    }

    &.main-message {
        .text {
            padding-left: 52px;
            &::before { content: none; } // removes the bubble triangle
        }
    }
}

.actions { //buttons styling
    $delay-hide: 0.15s;

    position: absolute;
    visibility: hidden;
    opacity: 0;
    z-index: 5;
    right: 3px;
    bottom: -2px;
    height: 18px;
    transition: visibility 0s $delay-hide, opacity $delay-hide 0s, bottom $delay-hide 0s;
}

.message:hover,
.message:focus,
.message:focus-within,
.message:active {
    .actions {
        $delay-show: 0.3s;

        visibility: visible;
        opacity: 1;
        bottom: 7px;
        transition: visibility 0s $delay-show, opacity 0.15s $delay-show, bottom 0.15s $delay-show;
    }
}


#private-discussion-tab .unit > .message:nth-of-type(odd) { // alterning left and right style in private channels
    flex-direction: row-reverse;

    .character-body { transform: scaleX(-1); }

    .timestamp { right: 41px; }

    .actions { right: 39px; }

    p::before {
        left: initial;
        right: -8px;
        transform: rotate(180deg);
    }

    &.new p::before, &.unread p::before { border-right-color: white; }
}

</style>
