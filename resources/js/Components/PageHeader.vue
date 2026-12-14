<script setup>
import Icon from './Icon.vue';
defineProps({ title: String, subtitle: String, icon: String });
</script>
<template>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <span v-if="icon" class="mt-0.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-pine-900 text-brass-300"><Icon :name="icon" :size="22" /></span>
            <div>
                <h1 class="text-2xl font-bold leading-tight sm:text-[1.7rem]">{{ title }}</h1>
                <p v-if="subtitle" class="mt-1 max-w-2xl text-sm text-ink-muted">{{ subtitle }}</p>
            </div>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap items-center gap-2"><slot /></div>
    </div>
</template>
