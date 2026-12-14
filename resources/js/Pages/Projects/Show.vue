<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PriorityFlag from '@/Components/PriorityFlag.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ProjectForm from '@/Components/ProjectForm.vue';
import TaskForm from '@/Components/TaskForm.vue';
import Modal from '@/Components/Modal.vue';
import Uploader from '@/Components/Uploader.vue';
import AttachmentList from '@/Components/AttachmentList.vue';
import { actionIcon } from '@/lib/icons';
import { dueInfo, fmtDate, timeAgo } from '@/lib/format';

const props = defineProps({ project: Object, tasks: Array, activity: Array, users: Array, canDelete: Boolean });
const editing = ref(false);
const addingTask = ref(false);
const deleting = ref(false);
const busy = ref(false);
const files = ref(props.project.attachments);
watch(() => props.project.attachments, (v) => (files.value = v));
const filter = ref('all');
const shown = computed(() => props.tasks.filter((t) => filter.value === 'all' || (filter.value === 'open' ? t.status !== 'done' : t.status === 'done')));
const projectsForForm = computed(() => [{ id: props.project.id, name: props.project.name, color: props.project.color }]);
const remove = () => { busy.value = true; router.delete(`/projects/${props.project.id}`, { onFinish: () => (busy.value = false) }); };
</script>

<template>
    <Head :title="project.name" />
    <Link href="/projects" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-ink-muted hover:text-pine-700"><Icon name="chevron-left" :size="16" />All projects</Link>

    <header class="panel relative mb-6 overflow-hidden p-5 pl-7 sm:p-6 sm:pl-8">
        <span class="absolute inset-y-0 left-0 w-2" :style="{ background: project.color }" />
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 max-w-3xl">
                <div class="mb-2 flex flex-wrap items-center gap-2"><StatusBadge :status="project.status" kind="project" /><PriorityFlag :priority="project.priority" /></div>
                <h1 class="text-2xl font-bold sm:text-3xl">{{ project.name }}</h1>
                <p v-if="project.description" class="mt-2 whitespace-pre-line text-sm text-ink-soft">{{ project.description }}</p>
            </div>
            <div class="flex gap-2"><button class="btn btn-quiet" @click="editing = true"><Icon name="pencil" :size="16" />Edit</button><button class="btn btn-primary" @click="addingTask = true"><Icon name="plus" :size="16" />Add task</button><button v-if="canDelete" class="btn btn-quiet hover:!border-brick-500 hover:!text-brick-500" aria-label="Delete project" @click="deleting = true"><Icon name="trash" :size="16" /></button></div>
        </div>
        <div class="mt-5 grid gap-5 sm:grid-cols-[1.5fr_1fr_1fr_1fr]">
            <div><p class="mb-1.5 text-xs text-ink-muted">Overall progress</p><ProgressBar :value="project.progress" /></div>
            <div><p class="text-xs text-ink-muted">Tasks done</p><p class="font-display text-lg font-bold">{{ project.done_count }} <span class="text-sm font-normal text-ink-muted">of {{ project.task_count }}</span></p></div>
            <div><p class="text-xs text-ink-muted">Runs</p><p class="text-sm font-semibold">{{ fmtDate(project.start_date, false) }} to {{ fmtDate(project.due_date, false) }}</p></div>
            <div><p class="mb-1 text-xs text-ink-muted">Team</p><div class="flex -space-x-2"><Avatar v-for="m in project.members" :key="m.id" :user="m" :size="28" class="ring-2 ring-white" :title="m.name" /></div></div>
        </div>
    </header>

    <div class="grid gap-6 lg:grid-cols-[1.7fr_1fr]">
        <div class="space-y-6">
            <section class="panel">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3.5">
                    <h2 class="panel-title flex items-center gap-2"><Icon name="list-checks" class="text-pine-600" />Tasks</h2>
                    <div class="flex rounded-lg border border-line-strong p-0.5"><button v-for="[k, l] in [['all', 'All'], ['open', 'Open'], ['done', 'Done']]" :key="k" class="rounded-md px-2.5 py-1 text-xs font-semibold" :class="filter === k ? 'bg-pine-700 text-white' : 'text-ink-soft hover:bg-pine-50'" @click="filter = k">{{ l }}</button></div>
                </div>
                <EmptyState v-if="!shown.length" icon="clipboard-list" title="No tasks here yet" text="Add a task and give it milestones to track progress."><button class="btn btn-primary btn-sm" @click="addingTask = true">Add the first task</button></EmptyState>
                <ul v-else class="divide-y divide-line">
                    <li v-for="t in shown" :key="t.id">
                        <Link :href="`/tasks/${t.id}`" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5 hover:bg-paper">
                            <StatusBadge :status="t.status" class="w-28 justify-center" />
                            <div class="min-w-0 flex-1 basis-44"><p class="truncate font-semibold" :class="{ 'text-ink-muted line-through': t.status === 'done' }">{{ t.title }}</p><p class="text-xs" :class="dueInfo(t.due_date, t.status).tone">{{ dueInfo(t.due_date, t.status).text }}</p></div>
                            <div class="w-28"><ProgressBar :value="t.progress" slim /></div>
                            <Avatar v-if="t.assignee" :user="t.assignee" :size="28" :title="t.assignee.name" />
                            <span v-else class="flex h-7 w-7 items-center justify-center rounded-full border border-dashed border-line-strong text-ink-faint" title="Unassigned"><Icon name="user" :size="14" /></span>
                        </Link>
                    </li>
                </ul>
            </section>

            <section class="panel">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="paperclip" class="text-pine-600" />Project documents</h2><p class="text-xs text-ink-muted">Plans, contracts, site photos: anything the whole project needs.</p></div>
                <div class="space-y-4 p-5"><Uploader type="project" :id="project.id" @uploaded="(a) => (files = a)" /><AttachmentList :items="files" @changed="(a) => (files = a)" /></div>
            </section>
        </div>

        <aside class="space-y-6 self-start">
            <section class="panel">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="activity" class="text-pine-600" />Recent activity</h2></div>
                <p v-if="!activity.length" class="px-5 py-6 text-sm text-ink-muted">Changes to the project show up here.</p>
                <ul v-else class="divide-y divide-line"><li v-for="a in activity" :key="a.id" class="flex gap-3 px-5 py-3"><span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg" :class="actionIcon(a.action)[1]"><Icon :name="actionIcon(a.action)[0]" :size="14" /></span><p class="text-sm"><strong class="font-semibold">{{ a.user?.name }}</strong> {{ a.description }}<span class="block text-xs text-ink-faint">{{ timeAgo(a.created_at) }}</span></p></li></ul>
            </section>
            <p class="px-1 text-xs text-ink-muted">Created by {{ project.creator }} on {{ fmtDate(project.created_at) }}.</p>
        </aside>
    </div>

    <ProjectForm :show="editing" :project="project" :users="users" @close="editing = false" />
    <TaskForm :show="addingTask" :projects="projectsForForm" :users="users" :default-project-id="project.id" @close="addingTask = false" />
    <Modal :show="deleting" title="Delete this project?" icon="trash" @close="deleting = false">
        <p class="text-sm text-ink-soft">“{{ project.name }}”, all its tasks, milestones, progress notes and documents will be permanently removed. This can’t be undone.</p>
        <template #footer><button class="btn btn-quiet" @click="deleting = false">Keep it</button><button class="btn btn-danger" :disabled="busy" @click="remove"><Icon v-if="busy" name="loader" spin :size="16" />Delete project</button></template>
    </Modal>
</template>
