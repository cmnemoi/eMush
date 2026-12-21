<template>
    <div :class="['item']" v-if="item">
        <h3>{{ item.name }}</h3>
        <div class="card">
            <img :src="getItemImg(item.key)" :alt="item.name">
        </div>
        <p
class="description"
v-for="effect in item.effects"
:key="effect"
v-html="formatText(effect)"></p>
        <div v-for="action in item.actions" :key="action.id" >
            <ActionButton
                :action="action"
                @click="executeTargetAction(item, action)"
            />
        </div>

    </div>
</template>

<script lang="ts">
import { defineComponent } from "vue";
import { formatText } from "@/utils/formatText";
import { Action } from "@/entities/Action";
import ActionButton from "@/components/Utils/ActionButton.vue";
import { Item } from "@/entities/Item";
import { itemEnum } from "@/enums/item";

export default defineComponent ({
    name: "ItemCard",
    components: {
        ActionButton
    },
    props: {
        item: {
            type: Item,
            required: true
        }
    },
    computed: {
        actions(): Action[] {
            return this.item.actions;
        },
    },
    methods: {
        async executeTargetAction(target: Item, action: Action): Promise<void> {
            if (!action) throw new Error(`No action provided for item ${target.name}`);
            if (action.canExecute) {
                await this.executeAction({ target, action });
            }
        },
        formatText,
        getItemImg(itemName : string) : string {
            return itemEnum[itemName].image;
        }
    }
});

</script>

<style lang="scss" scoped>
@use "sass:color";
.item {
    min-width: 132px;
    width: 132px;
    padding-bottom: .4em;
    margin-right: 6px;
    background: $lightCyan url("/src/assets/images/neroncore_bg.svg") no-repeat right bottom;
    border-left: 2px solid #aad4e5;

    scroll-snap-align: start; // to control scroll snapping

    @include corner-bezel(0, 6.5px, 0);

    h3 {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 42px;
        margin: 0;
        padding: 0 5px .04em;
        background: #89e8fa;
        text-align: center;
        font-size: 1em;
        font-weight: normal;
        font-variant: small-caps;
        line-height: 1.1em;
    }

    .card {
        flex-direction: row;
        padding: 4px;
        justify-content: center;

        img {
            width: fit-content;
            height: fit-content;

        }
    }

    .description {
        margin: .8em 4px;
        flex: 1;
    }
}
</style>
