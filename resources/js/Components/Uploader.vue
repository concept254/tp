<script setup>
import { ref } from 'vue';
import FilePicker from './FilePicker.vue';
import Icon from './Icon.vue';
import { toast, errorMessage } from '@/lib/toast';

const props = defineProps({ type: { type: String, required: true }, id: { type: Number, required: true } });
const emit = defineEmits(['uploaded']);
const files = ref([]);
const pct = ref(0);
const busy = ref(false);

const send = async () => {
    if (!files.value.length) return;
    const body = new FormData();
    body.append('type', props.type);
    body.append('id', props.id);
    files.value.forEach((f) => body.append('files[]', f));
    busy.value = true; pct.value = 0;
    try {
        const { data } = await window.axios.post('/attachments', body, { onUploadProgress: (e) => (pct.value = Math.round((e.loaded / (e.total || 1)) * 100)) });
        emit('uploaded', data.attachments);
        toast(`${files.value.length} file${files.value.length > 1 ? 's' : ''} uploaded.`);
        files.value = [];
    } catch (e) {
        toast(errorMessage(e, 'Upload failed. Check the file size and try again.'), 'error');
    } finally { busy.value = false; }
};
</script>
<template>
    <div>
        <FilePicker v-model="files" />
        <div v-if="files.length" class="mt-3 flex items-center gap-3">
            <button class="btn btn-primary" :disabled="busy" @click="send"><Icon :name="busy ? 'loader' : 'upload'" :spin="busy" :size="16" />{{ busy ? `Uploading ${pct}%` : `Upload ${files.length} file${files.length > 1 ? 's' : ''}` }}</button>
            <div v-if="busy" class="h-1.5 flex-1 overflow-hidden rounded-full bg-pine-100"><div class="h-full bg-brass-500 transition-all" :style="{ width: pct + '%' }" /></div>
        </div>
    </div>
</template>
