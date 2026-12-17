<script setup>
defineProps({ size: { type: Number, default: 20 }, label: String });
</script>
<template>
    <span class="inline-flex items-center gap-2 text-pine-600" role="status">
        <svg class="spin" :width="size" :height="size" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".2" stroke-width="3" />
            <path d="M21 12a9 9 0 0 0-9-9" stroke="#ed1e24" stroke-width="3" stroke-linecap="round" />
        </svg>
        <span v-if="label" class="text-sm text-ink-muted">{{ label }}</span>
        <span v-else class="sr-only">Loading</span>
    </span>
</template>
