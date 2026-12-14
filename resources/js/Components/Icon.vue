<script setup>
import { icons } from '@/lib/icons';
defineProps({ name: String, size: { type: [Number, String], default: 18 }, spin: Boolean });
</script>
<template>
    <component :is="icons[name] ?? icons.info" :size="size" :stroke-width="1.9" :class="{ spin }" aria-hidden="true" />
</template>
