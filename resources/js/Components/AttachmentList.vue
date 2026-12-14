<script setup>
import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import Modal from './Modal.vue';
import { bytes, timeAgo } from '@/lib/format';
import { toast, errorMessage } from '@/lib/toast';

const props = defineProps({ items: { type: Array, default: () => [] }, grid: { type: Boolean, default: true } });
const emit = defineEmits(['changed']);
const page = usePage();
const lightbox = ref(null);
const doomed = ref(null);
const deleting = ref(false);

const remove = async () => {
    deleting.value = true;
    try {
        const { data } = await window.axios.delete(`/attachments/${doomed.value.id}`);
        emit('changed', data.attachments);
        toast('Document deleted.');
        doomed.value = null;
    } catch (e) { toast(errorMessage(e), 'error'); } finally { deleting.value = false; }
};
</script>
<template>
    <ul v-if="items.length" :class="grid ? 'grid gap-3 sm:grid-cols-2 xl:grid-cols-3' : 'space-y-2'">
        <li v-for="a in items" :key="a.id" class="group flex items-center gap-3 rounded-xl border border-line bg-white p-2.5">
            <button v-if="a.is_image" class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-pine-50" :aria-label="`Preview ${a.name}`" @click="lightbox = a"><img :src="a.url" :alt="a.name" loading="lazy" class="h-full w-full object-cover" /></button>
            <span v-else class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-pine-50 text-pine-600"><Icon name="file-text" :size="22" /></span>
            <div class="min-w-0 flex-1">
                <a :href="a.url" target="_blank" rel="noopener" class="block truncate text-sm font-semibold text-ink hover:text-pine-700">{{ a.name }}</a>
                <p class="truncate text-xs text-ink-muted">{{ bytes(a.size) }} · {{ a.uploader }} · {{ timeAgo(a.created_at) }}</p>
            </div>
            <a :href="`${a.url}?download=1`" class="btn btn-ghost !p-1.5" :aria-label="`Download ${a.name}`"><Icon name="download" :size="17" /></a>
            <button v-if="page.props.auth.user.is_super_admin" class="btn btn-ghost !p-1.5 hover:!text-brick-500" :aria-label="`Delete ${a.name}`" @click="doomed = a"><Icon name="trash" :size="17" /></button>
        </li>
    </ul>

    <Modal :show="!!lightbox" :title="lightbox?.name" icon="image" width="max-w-3xl" @close="lightbox = null"><img v-if="lightbox" :src="lightbox.url" :alt="lightbox.name" class="mx-auto max-h-[70vh] rounded-lg" /></Modal>
    <Modal :show="!!doomed" title="Delete this document?" icon="trash" @close="doomed = null">
        <p class="text-sm text-ink-soft">“{{ doomed?.name }}” will be removed for everyone. This can’t be undone.</p>
        <template #footer>
            <button class="btn btn-quiet" @click="doomed = null">Keep it</button>
            <button class="btn btn-danger" :disabled="deleting" @click="remove"><Icon v-if="deleting" name="loader" spin :size="16" />Delete document</button>
        </template>
    </Modal>
</template>
