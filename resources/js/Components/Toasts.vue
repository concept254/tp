<script setup>
import { toasts, dismiss } from '@/lib/toast';
import Icon from './Icon.vue';
</script>
<template>
    <div class="pointer-events-none fixed inset-x-0 bottom-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6" aria-live="polite">
        <TransitionGroup enter-active-class="transition duration-200" enter-from-class="translate-y-2 opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
            <div v-for="t in toasts" :key="t.id" class="pointer-events-auto flex max-w-sm items-start gap-2.5 rounded-xl px-4 py-3 text-sm font-medium text-white" :class="t.type === 'error' ? 'bg-brick-500' : 'bg-pine-900'">
                <Icon :name="t.type === 'error' ? 'alert-triangle' : 'circle-check'" class="mt-0.5 shrink-0 text-brass-300" />
                <span class="flex-1">{{ t.message }}</span>
                <button class="opacity-70 hover:opacity-100" aria-label="Dismiss" @click="dismiss(t.id)"><Icon name="x" :size="16" /></button>
            </div>
        </TransitionGroup>
    </div>
</template>
