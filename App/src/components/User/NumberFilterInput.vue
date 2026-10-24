<template>
    <span class="number-filter" :style="{ '--chars': chars }">
        <select :value="model.operator" @change="updateOperator">
            <option
                v-for="(symbol, operator) in COMPARISON_OPERATOR_SYMBOLS"
                :key="operator"
                :value="operator"
            >
                {{ symbol }}
            </option>
        </select>
        <input
            type="number"
            min="0"
            :max="MAX_VALUE"
            step="1"
            :value="model.value ?? ''"
            @keydown="preventNonDigitCharacters"
            @input="updateValue"
        >
        <span class="steppers" aria-hidden="true">
            <button type="button" tabindex="-1" @click="step(1)">▲</button>
            <button type="button" tabindex="-1" @click="step(-1)">▼</button>
        </span>
    </span>
</template>

<script setup lang="ts">
import { COMPARISON_OPERATOR_SYMBOLS, ComparisonOperator, NumberFilter } from '@/features/userProfile/models';
import { computed } from 'vue';

const MAX_VALUE = 999999;

const model = defineModel<NumberFilter>({ required: true });

const chars = computed((): integer => String(model.value.value ?? '').length || 1);

const updateOperator = (event: Event) => {
    model.value = { ...model.value, operator: (event.target as HTMLSelectElement).value as ComparisonOperator };
};

const preventNonDigitCharacters = (event: KeyboardEvent) => {
    if (['-', '+', 'e', 'E', '.', ','].includes(event.key)) {
        event.preventDefault();
    }
};

const clamp = (value: integer): integer => Math.min(MAX_VALUE, Math.max(0, value));

const setValue = (value: integer | null) => {
    model.value = { ...model.value, value: value === null ? null : clamp(value) };
};

const updateValue = (event: Event) => {
    const field = event.target as HTMLInputElement;
    const value = field.value === '' ? null : clamp(Math.trunc(Number(field.value)));
    setValue(value);
    // A value clamped to the one already set does not re-render the field.
    if (value !== null && String(value) !== field.value) {
        field.value = String(value);
    }
};

const step = (delta: integer) => {
    setValue((model.value.value ?? 0) + delta);
};
</script>

<style lang="scss" scoped>
.number-filter {
    display: inline-flex;
    align-items: stretch;
    gap: 2px;

    select {
        @include form-field;

        padding: .15em .2em;
    }

    input {
        @include form-field;

        box-sizing: content-box;
        width: calc(var(--chars) * 1ch);
        padding: .15em .35em;
        appearance: textfield;

        &::-webkit-outer-spin-button,
        &::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
    }

    .steppers {
        display: flex;
        flex-direction: column;
        justify-content: center;

        button {
            padding: 0 2px;
            color: inherit;
            font-size: .55em;
            line-height: 1.1;
            opacity: .7;
            user-select: none;
            touch-action: manipulation;

            &:hover {
                opacity: 1;
            }
        }
    }
}
</style>
