<script setup>
defineProps({ value: { type: Number, default: 0 }, slim: Boolean, showLabel: { type: Boolean, default: true } });
</script>
<template>
    <div class="flex items-center gap-2.5">
        <div class="flex-1 overflow-hidden rounded-full bg-pine-100" :class="slim ? 'h-1.5' : 'h-2.5'" role="progressbar" :aria-valuenow="value" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full rounded-full transition-all duration-500" :class="value >= 100 ? 'bg-moss-500' : 'bg-brass-500'" :style="{ width: value + '%' }" />
        </div>
        <span v-if="showLabel" class="w-9 text-right text-xs font-semibold tabular-nums text-ink-soft">{{ value }}%</span>
    </div>
</template>
