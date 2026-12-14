<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import Icon from './Icon.vue';

const props = defineProps({ show: Boolean, task: Object, projects: { type: Array, default: () => [] }, users: { type: Array, default: () => [] }, defaultProjectId: [Number, String] });
const emit = defineEmits(['close']);
const page = usePage();
const isAdmin = computed(() => page.props.auth.user.is_admin);
const editing = computed(() => !!props.task);

const blank = () => ({
    title: props.task?.title ?? '', description: props.task?.description ?? '', project_id: props.task?.project?.id ?? props.defaultProjectId ?? '',
    priority: props.task?.priority ?? 'medium', status: props.task?.status ?? 'todo', due_date: props.task?.due_date ?? '',
    assignee_id: props.task?.assignee?.id ?? (isAdmin.value ? '' : page.props.auth.user.id), milestones: [],
});
const form = useForm(blank());
const newMilestone = ref('');
watch(() => props.show, (v) => { if (v) { form.defaults(blank()); form.reset(); form.clearErrors(); newMilestone.value = ''; } });

const addMilestone = () => { const t = newMilestone.value.trim(); if (t) { form.milestones.push(t); newMilestone.value = ''; } };
const submit = () => {
    if (newMilestone.value.trim()) addMilestone();
    form.transform((d) => ({ ...d, project_id: d.project_id || null, assignee_id: d.assignee_id || null, due_date: d.due_date || null }));
    const opts = { preserveScroll: true, onSuccess: () => emit('close') };
    editing.value ? form.put(`/tasks/${props.task.id}`, opts) : form.post('/tasks', opts);
};
</script>

<template>
    <Modal :show="show" :title="editing ? 'Edit task' : 'New task'" :icon="editing ? 'pencil' : 'clipboard-list'" width="max-w-xl" @close="emit('close')">
        <form id="task-form" class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label" for="t-title">What needs doing?</label>
                <input id="t-title" v-model="form.title" class="field" placeholder="e.g. Replace the lobby light fittings" required />
                <p v-if="form.errors.title" class="error-text">{{ form.errors.title }}</p>
            </div>
            <div>
                <label class="label" for="t-desc">Details <span class="font-normal text-ink-faint">(optional)</span></label>
                <textarea id="t-desc" v-model="form.description" rows="3" class="field" placeholder="Anything the person doing it should know" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="t-project">Project</label>
                    <select id="t-project" v-model="form.project_id" class="field"><option value="">Standalone task (no project)</option><option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option></select>
                    <p v-if="form.errors.project_id" class="error-text">{{ form.errors.project_id }}</p>
                </div>
                <div>
                    <label class="label" for="t-due">Deadline</label>
                    <input id="t-due" v-model="form.due_date" type="date" class="field" />
                </div>
                <div>
                    <label class="label" for="t-pri">Priority</label>
                    <select id="t-pri" v-model="form.priority" class="field"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select>
                </div>
                <div v-if="isAdmin">
                    <label class="label" for="t-who">Assign to</label>
                    <select id="t-who" v-model="form.assignee_id" class="field"><option value="">Unassigned</option><option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option></select>
                </div>
                <div v-if="editing">
                    <label class="label" for="t-status">Status</label>
                    <select id="t-status" v-model="form.status" class="field"><option value="todo">To do</option><option value="in_progress">In progress</option><option value="review">In review</option><option value="done">Done</option></select>
                </div>
            </div>

            <div v-if="!editing" class="rounded-xl border border-line bg-paper p-4">
                <p class="flex items-center gap-2 text-sm font-semibold"><Icon name="milestone" :size="17" class="text-pine-600" />Milestones</p>
                <p class="mb-3 mt-0.5 text-xs text-ink-muted">Break the task into steps. Progress is measured by how many milestones are ticked off.</p>
                <ol v-if="form.milestones.length" class="mb-3 space-y-1.5">
                    <li v-for="(m, i) in form.milestones" :key="i" class="flex items-center gap-2 rounded-lg bg-white px-3 py-1.5 text-sm"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-pine-100 text-[11px] font-bold text-pine-700">{{ i + 1 }}</span><span class="flex-1">{{ m }}</span><button type="button" class="text-ink-muted hover:text-brick-500" aria-label="Remove milestone" @click="form.milestones.splice(i, 1)"><Icon name="x" :size="15" /></button></li>
                </ol>
                <div class="flex gap-2"><input v-model="newMilestone" class="field" placeholder="Add a milestone and press Enter" @keydown.enter.prevent="addMilestone" /><button type="button" class="btn btn-quiet" @click="addMilestone"><Icon name="plus" :size="16" />Add</button></div>
            </div>
        </form>
        <template #footer>
            <button class="btn btn-quiet" type="button" @click="emit('close')">Cancel</button>
            <button class="btn btn-primary" form="task-form" :disabled="form.processing"><Icon :name="form.processing ? 'loader' : 'check'" :spin="form.processing" :size="16" />{{ editing ? 'Save changes' : 'Create task' }}</button>
        </template>
    </Modal>
</template>
