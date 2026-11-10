<template>
    <div class="ship-panel" v-if="player">
        <div v-if="!loading" class="ship-panel-content">
            <p class="room">
                <span class="room-name">{{ room.name }}</span>
                <Statuses :statuses="room.statuses" type="room" />
            </p>
            <PhaserShip
                :player="player"
            />
            <SpaceBattleView
                v-if="player.canSeeSpaceBattle()"
                :player="player"
            />
            <MiniMap
                v-if="isMinimapOpen"
                @mousedown.stop
                @touchstart.stop
            />
            <PersonalNotesButton
                v-if="player.personalNotes?.hasAccess"
                :highlighted="displayNotes"
                @click="displayNotes = !displayNotes"
                @mousedown.stop
                @touchstart.stop
            />
            <PersonalNotes
                v-if="player.personalNotes?.hasAccess && displayNotes"
                :player="player"
                @close="displayNotes = false"
            />
            <RoomInventoryPanel
                v-if="isInventoryOpen"
                :items="room.items"
                @mousedown.stop
                @touchstart.stop
            />
            <component
                :is="targetPanel"
                v-else-if="isActionPanelOpen"
                :target="selectedTarget"
                @mousedown.stop
                @touchstart.stop
            />
        </div>
        <p v-else class="loading">
            {{ $t('loading') }}
        </p>
    </div>
</template>

<script lang="ts">
import CrewmatePanel from "@/components/Game/Ship/CrewmatePanel.vue";
import EquipmentPanel from "@/components/Game/Ship/EquipmentPanel.vue";
import MiniMap from "@/components/Game/Ship/MiniMap.vue";
import RoomInventoryPanel from "@/components/Game/Ship/RoomInventoryPanel.vue";
import Statuses from "@/components/Utils/Statuses.vue";
import TextualInterface from "@/components/Game/Ship/TextualInterface.vue";
import { Room } from "@/entities/Room";
import { Player } from "@/entities/Player";
import { mapActions, mapGetters } from "vuex";
import PhaserShip from "@/components/Game/Ship/PhaserShip.vue";
import { defineComponent } from "vue";
import SpaceBattleView from "@/components/Game/SpaceBattleView.vue";
import { Hunter } from "@/entities/Hunter";
import PersonalNotesButton from "@/components/Game/PersonalNotes/PersonalNotesButton.vue";
import PersonalNotes from "@/components/Game/PersonalNotes/PersonalNotes.vue";

export default defineComponent ({
    name: "ShipPanel",
    components: {
        PersonalNotes,
        PersonalNotesButton,
        PhaserShip,
        CrewmatePanel,
        EquipmentPanel,
        MiniMap,
        RoomInventoryPanel,
        Statuses,
        TextualInterface,
        SpaceBattleView
    },
    props: {
        player: Player
    },
    data() {
        return {
            displayNotes: false
        };
    },
    computed: {
        ...mapGetters({
            isInventoryOpen: 'room/isInventoryOpen',
            selectedTarget: 'room/selectedTarget',
            isMinimapAvailable: 'daedalus/isMinimapAvailable'
        }),
        room(): Room {
            const room = this.player?.room;
            if (!room) {
                throw new Error("Player room is not defined");
            }

            return room;
        },
        targetPanel() {
            return this.selectedTarget instanceof Player ? CrewmatePanel : EquipmentPanel;
        },
        isActionPanelOpen() {
            return this.selectedTarget !== null;
        },
        isMinimapOpen() {
            return this.isMinimapAvailable;
        }
    },
    methods: {
        ...mapActions({
            'executeAction': 'action/executeAction',
            'selectTarget': 'room/selectTarget'
        }),
        selectHunter(target: Hunter) {
            this.selectTarget({ target: target });
        }
    }
});
</script>

<style lang="scss" scoped>

.ship-panel {
    position: relative;
    flex-direction: row;
    width: 100%;
    max-width: $game-canvas-width;
    height: fit-content;
    max-height: 460px;

    // Keep in sync with the canvas heights in game/game.ts
    @media screen and (max-width: $breakpoint-desktop-s) {
        max-height: 500px;
    }
    @media screen and (max-width: $breakpoint-mobile-l) {
        max-height: 580px;
    }

    background: #09092d url("/src/assets/images/shipview/background.png") center repeat;

    .ship-panel-content {
        width: 100%;
        height: fit-content;
        flex-direction: row;
    }

    .ship-view {
        width: 100%;
        height: 100%;

        @include corner-bezel(6.5px, 6.5px, 0);
    }

    .room {
        position: absolute;
        z-index: 5;
        margin: 8px 16px;
        font-family: $font-pixel-square;
        font-size: 10px;
        font-weight: 700;
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: center;
        align-items: center;
        display: flex;

        .room-name {
            padding-right: 0.3em;
        }

    }

}

</style>
