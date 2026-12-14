<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PriorityFlag from '@/Components/PriorityFlag.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ProjectForm from '@/Components/ProjectForm.vue';
import Hint from '@/Components/Hint.vue';
import { fmtDate } from '@/lib/format';

const props = defineProps({ projects: Array, users: Array });
const filter = ref('all');
const q = ref('');
const creating = ref(false);
const filters = [['all', 'All'], ['active', 'Active'], ['planning', 'Planning'], ['on_hold', 'On hold'], ['completed', 'Completed']];

const shown = computed(() => props.projects.filter((p) => (filter.value === 'all' || p.status === filter.value) && p.name.toLowerCase().includes(q.value.toLowerCase())));
const count = (k) => (k === 'all' ? props.projects.length : props.projects.filter((p) => p.status === k).length);
</script>

<template>
    <Head title="Projects" />
    <PageHeader title="Projects" subtitle="Every piece of work lives in a project. Open one to see its tasks, team and documents." icon="folder-kanban">
        <button class="btn btn-primary" @click="creating = true"><Icon name="folder-plus" :size="17" />New project</button>
    </PageHeader>
    <Hint id="projects" title="Tip.">Tasks can sit inside a project or stand alone. A project’s progress is the average progress of its tasks.</Hint>

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="relative min-w-52 flex-1 sm:max-w-xs"><Icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-faint" /><input v-model="q" class="field !pl-9" placeholder="Search projects" aria-label="Search projects" /></div>
        <div class="flex flex-wrap gap-1.5"><button v-for="[k, l] in filters" :key="k" class="rounded-full border px-3 py-1 text-sm font-medium transition" :class="filter === k ? 'border-pine-700 bg-pine-700 text-white' : 'border-line-strong bg-white text-ink-soft hover:border-pine-300'" @click="filter = k">{{ l }} <span class="opacity-70">{{ count(k) }}</span></button></div>
    </div>

    <div v-if="!shown.length" class="panel"><EmptyState icon="folder-plus" :title="projects.length ? 'No projects match' : 'No projects yet'" :text="projects.length ? 'Try another filter or search.' : 'Start with the first one: a site, a building, a campaign.'"><button v-if="!projects.length" class="btn btn-primary" @click="creating = true">Create a project</button></EmptyState></div>
    <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <Link v-for="p in shown" :key="p.id" :href="`/projects/${p.id}`" class="panel group relative flex flex-col overflow-hidden p-5 pl-6 transition hover:border-pine-300">
            <span class="absolute inset-y-0 left-0 w-1.5" :style="{ background: p.color }" />
            <div class="mb-3 flex items-start justify-between gap-3"><h3 class="line-clamp-2 text-lg font-bold leading-snug group-hover:text-pine-700">{{ p.name }}</h3><StatusBadge :status="p.status" kind="project" /></div>
            <p class="mb-4 line-clamp-2 min-h-10 text-sm text-ink-muted">{{ p.description || 'No description yet.' }}</p>
            <ProgressBar :value="p.progress" />
            <div class="mt-4 flex items-center justify-between text-xs text-ink-muted">
                <span class="inline-flex items-center gap-1"><Icon name="list-checks" :size="14" />{{ p.done_count }}/{{ p.task_count }} tasks</span>
                <span class="inline-flex items-center gap-1" :class="p.is_overdue ? 'font-semibold text-brick-500' : ''"><Icon name="calendar" :size="14" />{{ p.due_date ? fmtDate(p.due_date, false) : 'No end date' }}</span>
                <PriorityFlag :priority="p.priority" :label="false" />
            </div>
            <div class="mt-4 flex -space-x-2"><Avatar v-for="m in p.members.slice(0, 5)" :key="m.id" :user="m" :size="28" class="ring-2 ring-white" /><span v-if="p.members.length > 5" class="flex h-7 w-7 items-center justify-center rounded-full bg-pine-100 text-[11px] font-bold ring-2 ring-white">+{{ p.members.length - 5 }}</span></div>
        </Link>
    </div>
    <ProjectForm :show="creating" :users="users" @close="creating = false" />
</template>
