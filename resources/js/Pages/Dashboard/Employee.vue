<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Hint from '@/Components/Hint.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import PriorityFlag from '@/Components/PriorityFlag.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { dueInfo, greeting, timeAgo } from '@/lib/format';

const props = defineProps({ stats: Object, focus: Array, needs_update: Array, projects: Array, recent: Array });
const user = computed(() => usePage().props.auth.user);
const tiles = computed(() => [
    { label: 'Open tasks', value: props.stats.open, icon: 'list-checks', tone: 'bg-pine-100 text-pine-700' },
    { label: 'Due in the next 7 days', value: props.stats.due_soon, icon: 'hourglass', tone: 'bg-brass-100 text-brass-700' },
    { label: 'Overdue', value: props.stats.overdue, icon: 'alert-triangle', tone: props.stats.overdue ? 'bg-brick-100 text-brick-500' : 'bg-pine-50 text-ink-faint' },
    { label: 'Finished this week', value: props.stats.done_week, icon: 'circle-check', tone: 'bg-moss-100 text-moss-600' },
]);
const today = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
</script>

<template>
    <Head title="Dashboard" />
    <PageHeader :title="`${greeting()}, ${user.name.split(' ')[0]}`" :subtitle="`${today}. Here’s where things stand.`" icon="smile">
        <Link href="/tasks?new=1" class="btn btn-primary"><Icon name="plus" :size="16" />New task</Link>
    </PageHeader>

    <Hint id="emp-dash" title="How progress works.">Add milestones to a task and tick them off as you go. The percentage you see everywhere is the share of milestones completed. Log a short note each day so your manager can see how it’s going.</Hint>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div v-for="t in tiles" :key="t.label" class="panel flex items-center gap-3.5 p-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" :class="t.tone"><Icon :name="t.icon" :size="22" /></span>
            <div><p class="font-display text-2xl font-bold leading-none">{{ t.value }}</p><p class="mt-1 text-xs text-ink-muted">{{ t.label }}</p></div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        <section class="space-y-6">
            <div v-if="needs_update.length" class="rounded-2xl border border-brass-300 bg-brass-50 p-4">
                <h2 class="flex items-center gap-2 text-base font-bold"><Icon name="history" class="text-brass-600" />Log today’s progress</h2>
                <p class="mb-3 text-sm text-ink-soft">These tasks are in progress but have no note for today yet.</p>
                <ul class="space-y-2">
                    <li v-for="t in needs_update" :key="t.id"><Link :href="`/tasks/${t.id}#progress`" class="flex items-center gap-3 rounded-lg bg-white px-3 py-2.5 text-sm font-medium hover:text-pine-700"><Icon name="pencil" :size="16" class="text-brass-600" /><span class="flex-1 truncate">{{ t.title }}</span><Icon name="arrow-right" :size="16" class="text-ink-faint" /></Link></li>
                </ul>
            </div>

            <div class="panel">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="target" class="text-pine-600" />Your focus</h2><Link href="/tasks" class="text-sm font-semibold text-pine-700 hover:underline">All tasks</Link></div>
                <EmptyState v-if="!focus.length" icon="rocket" title="Nothing on your plate" text="When a task is assigned to you, or you create one, it shows up here." />
                <ul v-else class="divide-y divide-line">
                    <li v-for="t in focus" :key="t.id">
                        <Link :href="`/tasks/${t.id}`" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5 hover:bg-paper">
                            <div class="min-w-0 flex-1 basis-56"><p class="truncate font-semibold">{{ t.title }}</p><p class="mt-0.5 flex items-center gap-2 text-xs text-ink-muted"><span v-if="t.project" class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full" :style="{ background: t.project.color }" />{{ t.project.name }}</span><span v-else>Standalone</span><PriorityFlag :priority="t.priority" :label="false" /></p></div>
                            <div class="w-32"><ProgressBar :value="t.progress" slim /></div>
                            <span class="w-28 text-right text-xs" :class="dueInfo(t.due_date, t.status).tone">{{ dueInfo(t.due_date, t.status).text }}</span>
                        </Link>
                    </li>
                </ul>
            </div>
        </section>

        <aside class="space-y-6">
            <div class="panel">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="folder-kanban" class="text-pine-600" />Your projects</h2></div>
                <EmptyState v-if="!projects.length" icon="folder-plus" title="No projects yet" text="Projects you belong to appear here." />
                <ul v-else class="divide-y divide-line">
                    <li v-for="p in projects" :key="p.id"><Link :href="`/projects/${p.id}`" class="block px-5 py-3.5 hover:bg-paper"><p class="mb-1.5 flex items-center gap-2 text-sm font-semibold"><span class="h-2.5 w-2.5 rounded-full" :style="{ background: p.color }" /><span class="flex-1 truncate">{{ p.name }}</span><span class="text-xs font-normal text-ink-muted">{{ p.task_count }} tasks</span></p><ProgressBar :value="p.progress" slim /></Link></li>
                </ul>
            </div>
            <div class="panel">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="history" class="text-pine-600" />Your recent notes</h2></div>
                <p v-if="!recent.length" class="px-5 py-6 text-sm text-ink-muted">Notes you log on tasks will be listed here.</p>
                <ul v-else class="divide-y divide-line">
                    <li v-for="r in recent" :key="r.id" class="px-5 py-3"><Link :href="`/tasks/${r.task_id}`" class="text-sm font-semibold hover:text-pine-700">{{ r.task }}</Link><p class="mt-0.5 line-clamp-2 text-sm text-ink-soft">{{ r.note }}</p><p class="mt-1 text-xs text-ink-faint">{{ timeAgo(r.created_at) }}</p></li>
                </ul>
            </div>
        </aside>
    </div>
</template>
