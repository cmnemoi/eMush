<template>
    <div class = "equipment-container">
        <div class="name-container">
            <p class="equipment-name">
                {{ getSelectedEquipment.name }}
                <Statuses :statuses="getSelectedEquipment.statuses" type="item" />
            </p>
            <button class="close-button" @click.stop="close">
                <img :src="getImgUrl('comms/close.png')" alt="close">
            </button>
        </div>
        <ActionPanel
            class="equipment-panel"
        />
    </div>
</template>

<script lang="ts">
import ActionPanel from "@/components/Game/Ship/ActionPanel.vue";
import Statuses from "@/components/Utils/Statuses.vue";
import { mapActions, mapGetters } from "vuex";
import { Equipment } from "@/entities/Equipment";
import { defineComponent } from "vue";
import { getImgUrl } from "@/utils/getImgUrl";

export default defineComponent ({
    components: {
        ActionPanel,
        Statuses
    },
    computed: {
        ...mapGetters('room', [
            'selectedTarget'
        ]),
        getSelectedEquipment(): Equipment
        {
            return this.selectedTarget;
        }
    },
    props: {
        target: Equipment
    },
    methods: {
        ...mapActions('room', [
            'unselectTarget'
        ]),
        getImgUrl,
        close(): void {
            this.unselectTarget();
        }
    }
});
</script>

<style lang="scss" scoped>

.equipment-container {
    z-index: 5;
    position: absolute;
    bottom: 0;
    width: 100%;

    .name-container {
        position: relative;
        background: #09092d;
        height: 32px;

        box-shadow:
            0 -2px 4px #000,
            0 -6px 16px #000;

        .close-button {
            position: absolute;
            top: 50%;
            right: 8px;
            transform: translateY(-50%);
            padding: 4px;
        }

        .equipment-name {
            text-align: center;
            font-variant: small-caps;
            margin: 0;
            padding: 8px 0;
            flex-direction: row;
            flex-wrap: wrap;
            justify-content: center;
            display: flex;

            :deep(.status) {
                vertical-align: middle;
                margin-left: 2px;
            }
        }
    }
}

</style>
