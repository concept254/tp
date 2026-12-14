<script setup>
import { computed, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import Icon from './Icon.vue';
import Avatar from './Avatar.vue';

const props = defineProps({ show: Boolean, project: Object, users: { type: Array, default: () => [] } });
const emit = defineEmits(['close']);
const page = usePage();
const isAdmin = computed(() => page.props.auth.user.is_admin);
const editing = computed(() => !!props.project);
const swatches = ['#14595E', '#2E8088', '#C9A24B', '#B4513C', '#3E8E5B', '#0E3B3F', '#876620', '#78AEAA'];

const blank = () => ({
    name: props.project?.name ?? '', description: props.project?.description ?? '', status: props.project?.status ?? 'active', priority: props.project?.priority ?? 'medium',
    color: props.project?.color ?? '#14595E', start_date: props.project?.start_date ?? '', due_date: props.project?.due_date ?? '', member_ids: props.project?.members?.map((m) => m.id) ?? [],
});
const form = useForm(blank());
watch(() => props.show, (v) => { if (v) { form.defaults(blank()); form.reset(); form.clearErrors(); } });

const toggle = (id) => { form.member_ids = form.member_ids.includes(id) ? form.member_ids.filter((x) => x !== id) : [...form.member_ids, id]; };
const submit = () => {
    form.transform((d) => ({ ...d, start_date: d.start_date || null, due_date: d.due_date || null }));
    const opts = { preserveScroll: true, onSuccess: () => emit('close') };
    editing.value ? form.put(`/projects/${props.project.id}`, opts) : form.post('/projects', opts);
};
</script>

<template>
    <Modal :show="show" :title="editing ? 'Edit project' : 'New project'" :icon="editing ? 'pencil' : 'folder-plus'" width="max-w-xl" @close="emit('close')">
        <form id="project-form" class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label" for="p-name">Project name</label>
                <input id="p-name" v-model="form.name" class="field" placeholder="e.g. Riverside Block A refurbishment" required />
                <p v-if="form.errors.name" class="error-text">{{ form.errors.name }}</p>
            </div>
            <div><label class="label" for="p-desc">What is this project about?</label><textarea id="p-desc" v-model="form.description" rows="3" class="field" /></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="p-status">Status</label><select id="p-status" v-model="form.status" class="field"><option value="planning">Planning</option><option value="active">Active</option><option value="on_hold">On hold</option><option value="completed">Completed</option></select></div>
                <div><label class="label" for="p-pri">Priority</label><select id="p-pri" v-model="form.priority" class="field"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
                <div><label class="label" for="p-start">Start date</label><input id="p-start" v-model="form.start_date" type="date" class="field" /></div>
                <div><label class="label" for="p-due">Target finish</label><input id="p-due" v-model="form.due_date" type="date" class="field" /><p v-if="form.errors.due_date" class="error-text">{{ form.errors.due_date }}</p></div>
            </div>
            <div>
                <span class="label">Colour</span>
                <div class="flex flex-wrap gap-2"><button v-for="c in swatches" :key="c" type="button" class="flex h-8 w-8 items-center justify-center rounded-full ring-offset-2 transition" :class="form.color === c ? 'ring-2 ring-ink' : ''" :style="{ background: c }" :aria-label="`Colour ${c}`" @click="form.color = c"><Icon v-if="form.color === c" name="check" :size="15" class="text-white" /></button></div>
            </div>
            <div v-if="isAdmin">
                <span class="label">Team on this project</span>
                <ul class="scroll-thin grid max-h-44 gap-1.5 overflow-y-auto sm:grid-cols-2">
                    <li v-for="u in users" :key="u.id">
                        <button type="button" class="flex w-full items-center gap-2 rounded-lg border px-2.5 py-1.5 text-left text-sm transition" :class="form.member_ids.includes(u.id) ? 'border-pine-500 bg-pine-50' : 'border-line hover:border-pine-300'" @click="toggle(u.id)">
                            <Avatar :user="u" :size="24" /><span class="flex-1 truncate">{{ u.name }}</span><Icon v-if="form.member_ids.includes(u.id)" name="check" :size="15" class="text-pine-700" />
                        </button>
                    </li>
                </ul>
            </div>
        </form>
        <template #footer>
            <button class="btn btn-quiet" type="button" @click="emit('close')">Cancel</button>
            <button class="btn btn-primary" form="project-form" :disabled="form.processing"><Icon :name="form.processing ? 'loader' : 'check'" :spin="form.processing" :size="16" />{{ editing ? 'Save changes' : 'Create project' }}</button>
        </template>
    </Modal>
</template>
