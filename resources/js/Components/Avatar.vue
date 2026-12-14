<script setup>
import { computed } from 'vue';
const props = defineProps({ user: Object, size: { type: Number, default: 32 }, presence: Boolean });
const tones = ['bg-pine-700 text-white', 'bg-brass-500 text-pine-950', 'bg-pine-500 text-white', 'bg-brass-300 text-pine-950', 'bg-pine-900 text-brass-300'];
const initials = computed(() => (props.user?.name ?? '?').split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase());
const tone = computed(() => tones[(props.user?.id ?? 0) % tones.length]);
</script>
<template>
    <span class="relative inline-flex shrink-0" :style="{ width: size + 'px', height: size + 'px' }">
        <img v-if="user?.avatar_url" :src="user.avatar_url" :alt="user.name" class="h-full w-full rounded-full object-cover" />
        <span v-else class="flex h-full w-full items-center justify-center rounded-full font-display font-bold" :class="tone" :style="{ fontSize: size * 0.38 + 'px' }">{{ initials }}</span>
        <span v-if="presence" class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-white" :class="user?.is_online ? 'bg-moss-500' : 'bg-ink-faint'" :title="user?.is_online ? 'Online now' : 'Offline'" />
    </span>
</template>
