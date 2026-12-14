<script setup>
import Icon from './Icon.vue';
import { PRIORITY } from '@/lib/format';
defineProps({ priority: String, label: { type: Boolean, default: true } });
</script>
<template>
    <span class="inline-flex items-center gap-1 text-xs font-medium" :class="PRIORITY[priority]?.cls" :title="`${PRIORITY[priority]?.label} priority`">
        <Icon :name="PRIORITY[priority]?.icon" :size="14" /><span v-if="label">{{ PRIORITY[priority]?.label }}</span>
    </span>
</template>
