<script setup>
import Icon from './Icon.vue';
import { STATUS, PROJECT_STATUS } from '@/lib/format';
defineProps({ status: String, kind: { type: String, default: 'task' } });
</script>
<template>
    <span v-if="kind === 'task'" class="chip" :class="STATUS[status]?.cls"><Icon :name="STATUS[status]?.icon" :size="13" />{{ STATUS[status]?.label }}</span>
    <span v-else class="chip" :class="PROJECT_STATUS[status]?.cls">{{ PROJECT_STATUS[status]?.label }}</span>
</template>
