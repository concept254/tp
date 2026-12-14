<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import MilestoneTrack from '@/Components/MilestoneTrack.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PriorityFlag from '@/Components/PriorityFlag.vue';
import TaskForm from '@/Components/TaskForm.vue';
import Modal from '@/Components/Modal.vue';
import FilePicker from '@/Components/FilePicker.vue';
import Uploader from '@/Components/Uploader.vue';
import AttachmentList from '@/Components/AttachmentList.vue';
import Hint from '@/Components/Hint.vue';
import { actionIcon } from '@/lib/icons';
import { dueInfo, fmtDate, fmtDateTime, timeAgo, todayISO } from '@/lib/format';
import { toast, errorMessage } from '@/lib/toast';

const props = defineProps({ task: Object, activity: Array, projects: Array, users: Array, canDelete: Boolean });
const t = ref(props.task);
watch(() => props.task, (v) => (t.value = v));
const me = computed(() => usePage().props.auth.user);

const editing = ref(false);
const deleting = ref(false);
const busy = ref(false);
const savingField = ref('');

// ---- Details (status, priority, deadline, project, assignee) -------------------------------
const saveField = (key, value) => {
    const body = {
        title: t.value.title, description: t.value.description, project_id: t.value.project?.id ?? null, priority: t.value.priority,
        status: t.value.status, due_date: t.value.due_date, assignee_id: t.value.assignee?.id ?? null, [key]: value === '' ? null : value,
    };
    savingField.value = key;
    router.put(`/tasks/${t.value.id}`, body, { preserveScroll: true, only: ['task', 'activity', 'flash'], onFinish: () => (savingField.value = '') });
};

// ---- Milestones ------------------------------------------------------------------------------
const applyMilestones = (d) => { t.value = { ...t.value, milestones: d.milestones, progress: d.progress, status: d.status }; };
const toggling = ref(null);
const toggle = async (m) => {
    toggling.value = m.id;
    try { applyMilestones((await window.axios.patch(`/milestones/${m.id}/toggle`)).data); }
    catch (e) { toast(errorMessage(e), 'error'); } finally { toggling.value = null; }
};
const newMs = reactive({ title: '', due_date: '', busy: false });
const addMs = async () => {
    if (!newMs.title.trim()) return;
    newMs.busy = true;
    try { applyMilestones((await window.axios.post(`/tasks/${t.value.id}/milestones`, { title: newMs.title, due_date: newMs.due_date || null })).data); newMs.title = ''; newMs.due_date = ''; }
    catch (e) { toast(errorMessage(e), 'error'); } finally { newMs.busy = false; }
};
const editMs = reactive({ id: null, title: '' });
const startEdit = (m) => { editMs.id = m.id; editMs.title = m.title; };
const saveMs = async (m) => {
    if (editMs.title.trim() && editMs.title !== m.title) {
        try { applyMilestones((await window.axios.put(`/milestones/${m.id}`, { title: editMs.title, due_date: m.due_date })).data); } catch (e) { toast(errorMessage(e), 'error'); }
    }
    editMs.id = null;
};
const delMs = async (m) => { try { applyMilestones((await window.axios.delete(`/milestones/${m.id}`)).data); toast('Milestone removed.'); } catch (e) { toast(errorMessage(e), 'error'); } };

// ---- Daily progress ----------------------------------------------------------------------------
const note = reactive({ note: '', hours: '', work_date: todayISO(), files: [], busy: false, pct: 0, error: '' });
const postNote = async () => {
    if (!note.note.trim()) { note.error = 'Write a short note about what you did.'; return; }
    note.error = ''; note.busy = true; note.pct = 0;
    const body = new FormData();
    body.append('note', note.note);
    if (note.hours !== '') body.append('hours', note.hours);
    body.append('work_date', note.work_date);
    note.files.forEach((f) => body.append('files[]', f));
    try {
        const { data } = await window.axios.post(`/tasks/${t.value.id}/updates`, body, { onUploadProgress: (e) => (note.pct = Math.round((e.loaded / (e.total || 1)) * 100)) });
        t.value = { ...t.value, status: data.status, updates: [data.update, ...t.value.updates] };
        Object.assign(note, { note: '', hours: '', files: [], work_date: todayISO() });
        toast('Progress logged.');
    } catch (e) { note.error = errorMessage(e); } finally { note.busy = false; }
};
const editU = reactive({ id: null, note: '', hours: '', busy: false });
const startEditU = (u) => { Object.assign(editU, { id: u.id, note: u.note, hours: u.hours ?? '' }); };
const saveU = async (u) => {
    editU.busy = true;
    try {
        const { data } = await window.axios.put(`/updates/${u.id}`, { note: editU.note, hours: editU.hours === '' ? null : editU.hours });
        t.value = { ...t.value, updates: t.value.updates.map((x) => (x.id === u.id ? data.update : x)) };
        editU.id = null; toast('Note updated.');
    } catch (e) { toast(errorMessage(e), 'error'); } finally { editU.busy = false; }
};
const addFilesFor = ref(null);
const setUpdateFiles = (u, a) => { t.value = { ...t.value, updates: t.value.updates.map((x) => (x.id === u.id ? { ...x, attachments: a } : x)) }; addFilesFor.value = null; };

const files = computed({ get: () => t.value.attachments, set: (v) => (t.value = { ...t.value, attachments: v }) });
const remove = () => { busy.value = true; router.delete(`/tasks/${t.value.id}`, { onFinish: () => (busy.value = false) }); };
const mine = (u) => u.user?.id === Number(me.value?.id);

onMounted(async () => {
    await nextTick();
    if (location.hash) document.querySelector(location.hash)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});
</script>

<template>
    <Head :title="t.title" />
    <Link :href="t.project ? `/projects/${t.project.id}` : '/tasks'" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-ink-muted hover:text-pine-700"><Icon name="chevron-left" :size="16" />{{ t.project ? t.project.name : 'All tasks' }}</Link>

    <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0 max-w-3xl">
            <div class="mb-2 flex flex-wrap items-center gap-2"><StatusBadge :status="t.status" /><PriorityFlag :priority="t.priority" /><span class="text-xs" :class="dueInfo(t.due_date, t.status).tone"><Icon name="calendar" :size="13" class="mr-1 inline" />{{ dueInfo(t.due_date, t.status).text }}</span></div>
            <h1 class="text-2xl font-bold leading-tight sm:text-3xl">{{ t.title }}</h1>
            <p v-if="t.description" class="mt-2 whitespace-pre-line text-sm text-ink-soft">{{ t.description }}</p>
        </div>
        <div class="flex gap-2"><button class="btn btn-quiet" @click="editing = true"><Icon name="pencil" :size="16" />Edit</button><button v-if="canDelete" class="btn btn-quiet hover:!border-brick-500 hover:!text-brick-500" aria-label="Delete task" @click="deleting = true"><Icon name="trash" :size="16" /></button></div>
    </header>

    <div class="grid gap-6 lg:grid-cols-[1.8fr_1fr]">
        <div class="min-w-0 space-y-6">
            <!-- Milestones -->
            <section class="panel">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="milestone" class="text-pine-600" />Milestones</h2><span class="font-display text-xl font-bold">{{ t.progress }}%</span></div>
                <div class="space-y-5 p-5">
                    <MilestoneTrack :milestones="t.milestones" :progress="t.progress" />
                    <Hint v-if="!t.milestones.length" id="no-milestones" title="No milestones yet.">Add the steps this task needs. Each one you complete moves the percentage forward. Until then progress follows the status.</Hint>
                    <ul v-if="t.milestones.length" class="divide-y divide-line rounded-xl border border-line">
                        <li v-for="m in t.milestones" :key="m.id" class="group flex items-center gap-3 px-3.5 py-2.5">
                            <button class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 transition" :class="m.is_done ? 'border-brass-500 bg-brass-500 text-pine-950' : 'border-line-strong text-transparent hover:border-pine-500'" :aria-label="m.is_done ? `Reopen ${m.title}` : `Complete ${m.title}`" :disabled="toggling === m.id" @click="toggle(m)">
                                <Icon v-if="toggling === m.id" name="loader" spin :size="13" class="!text-pine-600" /><Icon v-else name="check" :size="14" />
                            </button>
                            <div class="min-w-0 flex-1">
                                <input v-if="editMs.id === m.id" v-model="editMs.title" class="field !py-1" autofocus @keydown.enter="saveMs(m)" @keydown.esc="editMs.id = null" @blur="saveMs(m)" />
                                <p v-else class="truncate text-sm" :class="m.is_done ? 'text-ink-muted line-through' : 'font-medium'">{{ m.title }}</p>
                                <p v-if="m.is_done && m.done_at" class="text-xs text-moss-600">Done {{ timeAgo(m.done_at) }}</p>
                                <p v-else-if="m.due_date" class="text-xs text-ink-muted">Target {{ fmtDate(m.due_date, false) }}</p>
                            </div>
                            <button class="btn btn-ghost !p-1.5 sm:opacity-0 sm:group-hover:opacity-100" aria-label="Rename milestone" @click="startEdit(m)"><Icon name="pencil" :size="15" /></button>
                            <button v-if="canDelete" class="btn btn-ghost !p-1.5 hover:!text-brick-500 sm:opacity-0 sm:group-hover:opacity-100" aria-label="Delete milestone" @click="delMs(m)"><Icon name="trash" :size="15" /></button>
                        </li>
                    </ul>
                    <form class="flex flex-wrap gap-2" @submit.prevent="addMs"><input v-model="newMs.title" class="field min-w-48 flex-1" placeholder="Add a milestone, e.g. “Contractor signed off”" aria-label="New milestone" /><input v-model="newMs.due_date" type="date" class="field !w-auto" aria-label="Milestone target date" /><button class="btn btn-quiet" :disabled="newMs.busy || !newMs.title.trim()"><Icon :name="newMs.busy ? 'loader' : 'plus'" :spin="newMs.busy" :size="16" />Add</button></form>
                </div>
            </section>

            <!-- Daily progress -->
            <section id="progress" class="panel scroll-mt-20">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="history" class="text-pine-600" />Daily progress</h2><p class="text-xs text-ink-muted">A short note on what moved today. Attach photos or documents as proof of work.</p></div>
                <div class="space-y-4 p-5">
                    <form class="space-y-3 rounded-xl border border-line bg-paper p-4" @submit.prevent="postNote">
                        <textarea v-model="note.note" rows="3" class="field" placeholder="What did you get done on this task today?" aria-label="Progress note" />
                        <div class="grid gap-3 sm:grid-cols-2"><div><label class="label" for="n-date">Date</label><input id="n-date" v-model="note.work_date" type="date" :max="todayISO()" class="field" /></div><div><label class="label" for="n-hrs">Hours spent <span class="font-normal text-ink-faint">(optional)</span></label><input id="n-hrs" v-model="note.hours" type="number" min="0" max="24" step="0.25" class="field" placeholder="e.g. 3.5" /></div></div>
                        <FilePicker v-model="note.files" />
                        <p v-if="note.error" class="error-text">{{ note.error }}</p>
                        <div class="flex items-center gap-3"><button class="btn btn-primary" :disabled="note.busy"><Icon :name="note.busy ? 'loader' : 'send'" :spin="note.busy" :size="16" />{{ note.busy ? (note.files.length ? `Uploading ${note.pct}%` : 'Saving…') : 'Log progress' }}</button><div v-if="note.busy && note.files.length" class="h-1.5 flex-1 overflow-hidden rounded-full bg-pine-100"><div class="h-full bg-brass-500 transition-all" :style="{ width: note.pct + '%' }" /></div></div>
                    </form>

                    <p v-if="!t.updates.length" class="py-4 text-center text-sm text-ink-muted">No progress logged yet. Your first note starts the timeline.</p>
                    <ol v-else class="relative space-y-5 border-l-2 border-pine-100 pl-6">
                        <li v-for="u in t.updates" :key="u.id" class="relative">
                            <span class="absolute -left-[1.95rem] top-1 flex h-5 w-5 items-center justify-center rounded-full border-2 border-brass-500 bg-white" />
                            <div class="mb-1 flex flex-wrap items-center gap-2 text-sm"><Avatar :user="u.user" :size="24" /><strong class="font-semibold">{{ u.user?.name }}</strong><span class="text-ink-muted">{{ fmtDate(u.work_date) }}</span><span v-if="u.hours" class="chip bg-pine-50 text-ink-soft"><Icon name="timer" :size="12" />{{ u.hours }} h</span><span class="ml-auto text-xs text-ink-faint">{{ timeAgo(u.created_at) }}</span></div>
                            <div v-if="editU.id === u.id" class="space-y-2"><textarea v-model="editU.note" rows="3" class="field" /><div class="flex items-center gap-2"><input v-model="editU.hours" type="number" step="0.25" min="0" max="24" class="field !w-28" placeholder="Hours" /><button class="btn btn-primary btn-sm" :disabled="editU.busy" @click="saveU(u)"><Icon v-if="editU.busy" name="loader" spin :size="14" />Save</button><button class="btn btn-quiet btn-sm" @click="editU.id = null">Cancel</button></div></div>
                            <p v-else class="whitespace-pre-line text-sm text-ink-soft">{{ u.note }}</p>
                            <AttachmentList v-if="u.attachments.length" :items="u.attachments" class="mt-3" @changed="(a) => setUpdateFiles(u, a)" />
                            <div v-if="mine(u) || $page.props.auth.user.is_admin" class="mt-2 flex gap-1">
                                <button v-if="editU.id !== u.id" class="btn btn-ghost btn-sm" @click="startEditU(u)"><Icon name="pencil" :size="14" />Edit note</button>
                                <button class="btn btn-ghost btn-sm" @click="addFilesFor = addFilesFor === u.id ? null : u.id"><Icon name="paperclip" :size="14" />Add files</button>
                            </div>
                            <Uploader v-if="addFilesFor === u.id" class="mt-2" type="update" :id="u.id" @uploaded="(a) => setUpdateFiles(u, a)" />
                        </li>
                    </ol>
                </div>
            </section>

            <!-- Documents -->
            <section class="panel">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="paperclip" class="text-pine-600" />Task documents</h2><p class="text-xs text-ink-muted">Files that belong to the task as a whole. Files attached to a daily note stay with that note.</p></div>
                <div class="space-y-4 p-5"><Uploader type="task" :id="t.id" @uploaded="(a) => (files = a)" /><AttachmentList :items="files" @changed="(a) => (files = a)" /></div>
            </section>
        </div>

        <aside class="space-y-6 self-start lg:sticky lg:top-20">
            <section class="panel">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5"><h2 class="panel-title">Details</h2><Icon v-if="savingField" name="loader" spin :size="16" class="text-pine-600" /></div>
                <dl class="space-y-4 p-5 text-sm">
                    <div><dt class="label">Status</dt><dd><select class="field" :value="t.status" @change="saveField('status', $event.target.value)"><option value="todo">To do</option><option value="in_progress">In progress</option><option value="review">In review</option><option value="done">Done</option></select></dd></div>
                    <div><dt class="label">Deadline</dt><dd><input type="date" class="field" :value="t.due_date ?? ''" @change="saveField('due_date', $event.target.value)" /></dd></div>
                    <div><dt class="label">Priority</dt><dd><select class="field" :value="t.priority" @change="saveField('priority', $event.target.value)"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></dd></div>
                    <div><dt class="label">Project</dt><dd><select class="field" :value="t.project?.id ?? ''" @change="saveField('project_id', $event.target.value)"><option value="">Standalone</option><option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option></select></dd></div>
                    <div v-if="users.length"><dt class="label">Assigned to</dt><dd><select class="field" :value="t.assignee?.id ?? ''" @change="saveField('assignee_id', $event.target.value)"><option value="">Unassigned</option><option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option></select></dd></div>
                    <div v-else><dt class="label">Assigned to</dt><dd class="flex items-center gap-2"><template v-if="t.assignee"><Avatar :user="t.assignee" :size="26" />{{ t.assignee.name }}</template><span v-else class="text-ink-muted">Unassigned</span></dd></div>
                    <div class="border-t border-line pt-3 text-xs text-ink-muted"><p>Created by {{ t.creator }} · {{ fmtDate(t.created_at) }}</p><p v-if="t.completed_at" class="text-moss-600">Completed {{ fmtDateTime(t.completed_at) }}</p></div>
                </dl>
            </section>
            <section class="panel">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="activity" class="text-pine-600" />Activity</h2></div>
                <p v-if="!activity.length" class="px-5 py-5 text-sm text-ink-muted">Nothing yet.</p>
                <ul v-else class="divide-y divide-line"><li v-for="a in activity" :key="a.id" class="flex gap-3 px-5 py-2.5"><span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg" :class="actionIcon(a.action)[1]"><Icon :name="actionIcon(a.action)[0]" :size="14" /></span><p class="text-sm leading-snug"><strong class="font-semibold">{{ a.user?.name }}</strong> {{ a.description }}<span class="block text-xs text-ink-faint">{{ timeAgo(a.created_at) }}</span></p></li></ul>
            </section>
        </aside>
    </div>

    <TaskForm :show="editing" :task="t" :projects="projects" :users="users" @close="editing = false" />
    <Modal :show="deleting" title="Delete this task?" icon="trash" @close="deleting = false">
        <p class="text-sm text-ink-soft">“{{ t.title }}” with its milestones, progress notes and documents will be permanently removed. This can’t be undone.</p>
        <template #footer><button class="btn btn-quiet" @click="deleting = false">Keep it</button><button class="btn btn-danger" :disabled="busy" @click="remove"><Icon v-if="busy" name="loader" spin :size="16" />Delete task</button></template>
    </Modal>
</template>
