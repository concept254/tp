<script setup>
import { ref } from 'vue';
import Icon from './Icon.vue';
const props = defineProps({ id: { type: String, required: true }, title: String });
const key = `tee-hint-${props.id}`;
let hidden = false;
try { hidden = localStorage.getItem(key) === '1'; } catch (e) { /* storage blocked */ }
const open = ref(!hidden);
const close = () => { open.value = false; try { localStorage.setItem(key, '1'); } catch (e) { /* ignore */ } };
</script>
<template>
    <div v-if="open" class="mb-5 flex items-start gap-3 rounded-xl border border-brass-300/60 bg-brass-50 px-4 py-3 text-sm text-ink-soft">
        <Icon name="lightbulb" class="mt-0.5 shrink-0 text-brass-600" />
        <div class="flex-1"><strong v-if="title" class="font-semibold text-ink">{{ title }} </strong><slot /></div>
        <button class="text-ink-muted hover:text-ink" aria-label="Hide this tip" @click="close"><Icon name="x" :size="16" /></button>
    </div>
</template>
