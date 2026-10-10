<template>
    <section class="profile-panel">
        <div class="profile-panel-header">
            <h2 class="profile-panel-title">{{ title }}</h2>
            <div v-if="$slots['title-actions']" class="profile-panel-title-actions">
                <slot name="title-actions" />
            </div>
        </div>
        <slot />
    </section>
</template>

<script setup lang="ts">
defineProps<{
    title: string;
}>();
</script>

<style lang="scss" scoped>
.profile-panel {
    background-color: #292C69;
    box-shadow: 0 0 8px rgba(57, 101, 251, 0.3);

    .profile-panel-header {
        position: relative;
        padding: 8px 16px;
        background-color: #20224D;
        background-image: radial-gradient(circle at 1px 1px, #232344 1px, transparent 0);
        background-size: 8px 8px;
        border-bottom: 1px solid rgba(0, 0, 0, 0.2);

        .profile-panel-title {
            margin: 0;
            padding: 0 40px;
            font-size: 18px;
            text-align: center;
        }

        .profile-panel-title-actions {
            position: absolute;
            top: 50%;
            right: 8px;
            transform: translateY(-50%);
        }
    }
}
</style>
