<script setup>
import Icon from './Icon.vue';
defineProps({ icon: { type: String, default: 'inbox' }, title: String, text: String });
</script>
<template>
    <div class="flex flex-col items-center px-6 py-12 text-center">
        <span class="mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-pine-50 text-pine-500"><Icon :name="icon" :size="26" /></span>
        <h3 class="text-base font-bold">{{ title }}</h3>
        <p v-if="text" class="mt-1 max-w-sm text-sm text-ink-muted">{{ text }}</p>
        <div v-if="$slots.default" class="mt-4"><slot /></div>
    </div>
</template>
