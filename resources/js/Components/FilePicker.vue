<script setup>
import { ref } from 'vue';
import Icon from './Icon.vue';
import { bytes } from '@/lib/format';

const files = defineModel({ type: Array, default: () => [] });
defineProps({ hint: { type: String, default: 'Photos, documents, spreadsheets, video: up to 25 MB each' } });
const input = ref(null);
const over = ref(false);

const add = (list) => { files.value = [...files.value, ...Array.from(list)].slice(0, 10); };
const drop = (e) => { over.value = false; add(e.dataTransfer.files); };
const remove = (i) => { files.value = files.value.filter((_, x) => x !== i); };
const isImg = (f) => f.type.startsWith('image/');
</script>
<template>
    <div>
        <div class="flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2 border-dashed px-4 py-5 text-center transition" :class="over ? 'border-brass-500 bg-brass-50' : 'border-line-strong bg-paper hover:border-pine-300'"
             @click="input.click()" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="drop" role="button" tabindex="0" @keydown.enter="input.click()">
            <Icon name="upload" class="text-pine-500" :size="22" />
            <p class="text-sm font-medium text-ink-soft">Drop files here or <span class="text-pine-700 underline">browse</span></p>
            <p class="text-xs text-ink-muted">{{ hint }}</p>
            <input ref="input" type="file" multiple class="hidden" @change="add($event.target.files); $event.target.value = ''" />
        </div>
        <ul v-if="files.length" class="mt-3 grid gap-2 sm:grid-cols-2">
            <li v-for="(f, i) in files" :key="i" class="flex items-center gap-2.5 rounded-lg border border-line bg-white p-2">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-pine-50 text-pine-600"><Icon :name="isImg(f) ? 'file-image' : 'file-text'" /></span>
                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium">{{ f.name }}</span><span class="text-xs text-ink-muted">{{ bytes(f.size) }}</span></span>
                <button type="button" class="btn btn-ghost !p-1" aria-label="Remove file" @click="remove(i)"><Icon name="x" :size="16" /></button>
            </li>
        </ul>
    </div>
</template>
