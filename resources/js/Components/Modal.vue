<script setup>
import { onBeforeUnmount, watch } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({ show: Boolean, title: String, icon: String, width: { type: String, default: 'max-w-lg' } });
const emit = defineEmits(['close']);
const onKey = (e) => e.key === 'Escape' && emit('close');
watch(() => props.show, (v) => {
    document.body.style.overflow = v ? 'hidden' : '';
    v ? window.addEventListener('keydown', onKey) : window.removeEventListener('keydown', onKey);
});
onBeforeUnmount(() => { window.removeEventListener('keydown', onKey); document.body.style.overflow = ''; });
</script>
<template>
    <Teleport to="body">
        <Transition enter-active-class="transition duration-150" enter-from-class="opacity-0" leave-active-class="transition duration-100" leave-to-class="opacity-0">
            <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-pine-950/55 p-0 sm:items-center sm:p-4" @mousedown.self="emit('close')">
                <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-[1.25rem] bg-white sm:rounded-[1.25rem]" :class="width" role="dialog" aria-modal="true">
                    <header class="flex items-center gap-3 border-b border-line px-5 py-4">
                        <span v-if="icon" class="flex h-9 w-9 items-center justify-center rounded-lg bg-pine-50 text-pine-700"><Icon :name="icon" /></span>
                        <h2 class="flex-1 text-lg font-bold">{{ title }}</h2>
                        <button class="btn btn-ghost !p-1.5" aria-label="Close" @click="emit('close')"><Icon name="x" /></button>
                    </header>
                    <div class="scroll-thin overflow-y-auto px-5 py-5"><slot /></div>
                    <footer v-if="$slots.footer" class="flex flex-wrap justify-end gap-2 border-t border-line bg-paper px-5 py-3"><slot name="footer" /></footer>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
