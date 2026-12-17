<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PriorityFlag from '@/Components/PriorityFlag.vue';
import EmptyState from '@/Components/EmptyState.vue';
import TaskForm from '@/Components/TaskForm.vue';
import Hint from '@/Components/Hint.vue';
import { dueInfo, STATUS } from '@/lib/format';
import { toast, errorMessage } from '@/lib/toast';

const props = defineProps({ tasks: Array, projects: Array, users: Array, filters: Object });
const list = ref(props.tasks.map((t) => ({ ...t })));
const view = ref((() => { try { return localStorage.getItem('tee-task-view') || 'list'; } catch (e) { return 'list'; } })());
const q = ref('');
const project = ref(props.filters.project ?? '');
const status = ref(props.filters.status ?? '');
const who = ref('');
const overdueOnly = ref(false);
const creating = ref(false);
const saving = ref(null);
const dragging = ref(null);
const over = ref(null);
onMounted(() => { if (props.filters.new) creating.value = true; });
const setView = (v) => { view.value = v; try { localStorage.setItem('tee-task-view', v); } catch (e) { /* ignore */ } };

const shown = computed(() => list.value.filter((t) =>
    t.title.toLowerCase().includes(q.value.toLowerCase())
    && (!project.value || (project.value === 'none' ? !t.project : t.project?.id === Number(project.value)))
    && (!status.value || t.status === status.value)
    && (!who.value || t.assignee?.id === Number(who.value))
    && (!overdueOnly.value || t.is_overdue)));
const columns = computed(() => Object.keys(STATUS).map((k) => ({ key: k, ...STATUS[k], items: shown.value.filter((t) => t.status === k) })));

const move = async (task, to) => {
    if (!task || task.status === to) return;
    const prev = task.status;
    task.status = to; saving.value = task.id;
    try {
        const { data } = await window.axios.patch(`/tasks/${task.id}/status`, { status: to });
        Object.assign(task, data.task);
        toast(`Moved to ${STATUS[to].label}.`);
    } catch (e) { task.status = prev; toast(errorMessage(e), 'error'); } finally { saving.value = null; }
};
const drop = (key) => { const t = list.value.find((x) => x.id === dragging.value); dragging.value = null; over.value = null; move(t, key); };
</script>

<template>
    <Head title="Tasks" />
    <PageHeader :title="$page.props.auth.user.is_admin ? 'All tasks' : 'My tasks'" subtitle="Switch between a list and a board. On the board, drag a card to change its status." icon="list-checks">
        <div class="flex rounded-lg border border-line-strong bg-white p-0.5"><button class="btn btn-sm" :class="view === 'list' ? 'btn-primary' : 'btn-ghost'" @click="setView('list')"><Icon name="list" :size="15" />List</button><button class="btn btn-sm" :class="view === 'board' ? 'btn-primary' : 'btn-ghost'" @click="setView('board')"><Icon name="grid" :size="15" />Board</button></div>
        <button class="btn btn-primary" @click="creating = true"><Icon name="plus" :size="17" />New task</button>
    </PageHeader>
    <Hint id="tasks" title="Standalone or in a project.">You can create a task on its own or pick a project for it. Open any task to add milestones, log daily progress and upload documents.</Hint>

    <div class="mb-5 flex flex-wrap items-center gap-2.5">
        <div class="relative min-w-48 flex-1 sm:max-w-xs"><Icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-faint" /><input v-model="q" class="field !pl-9" placeholder="Search tasks" aria-label="Search tasks" /></div>
        <select v-model="project" class="field !w-auto" aria-label="Filter by project"><option value="">All projects</option><option value="none">Standalone only</option><option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option></select>
        <select v-if="view === 'list'" v-model="status" class="field !w-auto" aria-label="Filter by status"><option value="">Any status</option><option v-for="(s, k) in STATUS" :key="k" :value="k">{{ s.label }}</option></select>
        <select v-if="users.length" v-model="who" class="field !w-auto" aria-label="Filter by person"><option value="">Everyone</option><option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option></select>
        <label class="flex items-center gap-2 text-sm text-ink-soft"><input v-model="overdueOnly" type="checkbox" class="h-4 w-4 accent-brass-500" />Overdue only</label>
    </div>

    <div v-if="!shown.length" class="panel"><EmptyState icon="clipboard-check" :title="list.length ? 'No tasks match these filters' : 'No tasks yet'" :text="list.length ? 'Clear a filter to see more.' : 'Create a task to get started. Add milestones and progress will track itself.'"><button v-if="!list.length" class="btn btn-primary" @click="creating = true">Create a task</button></EmptyState></div>

    <!-- List view -->
    <div v-else-if="view === 'list'" class="panel overflow-hidden">
        <ul class="divide-y divide-line">
            <li v-for="t in shown" :key="t.id">
                <Link :href="`/tasks/${t.id}`" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5 hover:bg-paper">
                    <StatusBadge :status="t.status" class="w-28 justify-center" />
                    <div class="min-w-0 flex-1 basis-52">
                        <p class="truncate font-semibold" :class="{ 'text-ink-muted line-through': t.status === 'done' }">{{ t.title }}</p>
                        <p class="mt-0.5 flex items-center gap-2 text-xs text-ink-muted"><span v-if="t.project" class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full" :style="{ background: t.project.color }" />{{ t.project.name }}</span><span v-else>Standalone</span><PriorityFlag :priority="t.priority" :label="false" /></p>
                    </div>
                    <div class="w-32"><ProgressBar :value="t.progress" slim /></div>
                    <span class="w-28 text-right text-xs" :class="dueInfo(t.due_date, t.status).tone">{{ dueInfo(t.due_date, t.status).text }}</span>
                    <Avatar v-if="t.assignee" :user="t.assignee" :size="28" :title="t.assignee.name" /><span v-else class="h-7 w-7 rounded-full border border-dashed border-line-strong" title="Unassigned" />
                </Link>
            </li>
        </ul>
    </div>

    <!-- Board view -->
    <div v-else class="scroll-thin -mx-4 flex gap-4 overflow-x-auto px-4 pb-4 sm:mx-0 sm:px-0">
        <section v-for="c in columns" :key="c.key" class="flex w-72 shrink-0 flex-col rounded-2xl border p-2.5 transition lg:w-0 lg:flex-1" :class="over === c.key ? 'border-brass-500 bg-brass-50' : 'border-line bg-pine-50/60'" @dragover.prevent="over = c.key" @dragleave="over = null" @drop.prevent="drop(c.key)">
            <h3 class="mb-2.5 flex items-center gap-2 px-1.5 text-sm font-bold"><span class="h-2.5 w-2.5 rounded-full" :class="c.dot" />{{ c.label }}<span class="ml-auto rounded-full bg-white px-2 text-xs font-semibold text-ink-muted">{{ c.items.length }}</span></h3>
            <div class="space-y-2.5">
                <article v-for="t in c.items" :key="t.id" draggable="true" class="relative cursor-grab rounded-xl border border-line bg-white p-3 active:cursor-grabbing" :class="{ 'opacity-50': dragging === t.id }" @dragstart="dragging = t.id" @dragend="dragging = null; over = null">
                    <div v-if="saving === t.id" class="absolute inset-0 z-10 flex items-center justify-center rounded-xl bg-white/70"><Icon name="loader" spin class="text-pine-600" /></div>
                    <Link :href="`/tasks/${t.id}`" class="line-clamp-2 text-sm font-semibold hover:text-pine-700">{{ t.title }}</Link>
                    <p v-if="t.project" class="mt-1 flex items-center gap-1 truncate text-xs text-ink-muted"><span class="h-2 w-2 shrink-0 rounded-full" :style="{ background: t.project.color }" />{{ t.project.name }}</p>
                    <div class="mt-2.5"><ProgressBar :value="t.progress" slim /></div>
                    <div class="mt-2.5 flex items-center justify-between"><span class="text-xs" :class="dueInfo(t.due_date, t.status).tone">{{ dueInfo(t.due_date, t.status).text }}</span><div class="flex items-center gap-2"><PriorityFlag :priority="t.priority" :label="false" /><Avatar v-if="t.assignee" :user="t.assignee" :size="22" /></div></div>
                    <select class="field mt-2.5 !py-1 text-xs sm:hidden" :value="t.status" aria-label="Change status" @change="move(t, $event.target.value)"><option v-for="(s, k) in STATUS" :key="k" :value="k">{{ s.label }}</option></select>
                </article>
                <p v-if="!c.items.length" class="rounded-xl border border-dashed border-line-strong px-3 py-6 text-center text-xs text-ink-faint">Drop a task here</p>
            </div>
        </section>
    </div>

    <TaskForm :show="creating" :projects="projects" :users="users" :default-project-id="project && project !== 'none' ? Number(project) : undefined" @close="creating = false" />
</template>
