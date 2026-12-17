<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Chart from '@/Components/Chart.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import Spinner from '@/Components/Spinner.vue';
import ShieldLoader from '@/Components/ShieldLoader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Hint from '@/Components/Hint.vue';
import { actionIcon } from '@/lib/icons';
import { dueInfo, fmtDate, greeting, timeAgo, STATUS } from '@/lib/format';
import { toast, errorMessage } from '@/lib/toast';

const props = defineProps({ stats: Object, team: Array, activity: Array, review: Array });
const days = ref(30);
const data = ref(null);
const loading = ref(true);

const load = async () => {
    loading.value = true;
    try { data.value = (await window.axios.get('/admin/analytics', { params: { days: days.value } })).data; }
    catch (e) { toast(errorMessage(e, 'Couldn’t load the charts.'), 'error'); }
    finally { loading.value = false; }
};
onMounted(load);
watch(days, load);

const tiles = computed(() => [
    { label: 'Team online now', value: `${props.stats.online} of ${props.stats.team}`, icon: 'users', tone: 'bg-moss-100 text-moss-600' },
    { label: 'Active projects', value: props.stats.projects, icon: 'folder-kanban', tone: 'bg-pine-100 text-pine-700' },
    { label: 'Open tasks', value: props.stats.open_tasks, icon: 'list-checks', tone: 'bg-pine-100 text-pine-700' },
    { label: 'Overdue', value: props.stats.overdue, icon: 'alert-triangle', tone: props.stats.overdue ? 'bg-brick-100 text-brick-500' : 'bg-pine-50 text-ink-faint' },
    { label: 'Waiting for review', value: props.stats.in_review, icon: 'eye', tone: 'bg-brass-100 text-brass-700' },
]);

const gridColor = '#ececef';
const timeline = computed(() => data.value && {
    labels: data.value.timeline.map((d) => fmtDate(d.date, false)),
    datasets: [
        { label: 'Tasks completed', data: data.value.timeline.map((d) => d.completed), borderColor: '#050708', backgroundColor: 'rgba(5,7,8,.06)', fill: true, tension: 0.35, pointRadius: 0, borderWidth: 2.5 },
        { label: 'Tasks created', data: data.value.timeline.map((d) => d.created), borderColor: '#ed1e24', tension: 0.35, pointRadius: 0, borderWidth: 2.5 },
        { label: 'Daily notes logged', data: data.value.timeline.map((d) => d.updates), borderColor: '#9b9fa6', borderDash: [5, 4], tension: 0.35, pointRadius: 0, borderWidth: 2 },
    ],
});
const lineOpts = { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } }, scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor } } } };

const statusChart = computed(() => data.value && {
    labels: data.value.status.map((s) => STATUS[s.status].label),
    datasets: [{ data: data.value.status.map((s) => s.count), backgroundColor: ['#d2d2d7', '#3c3c42', '#ed1e24', '#3e8e5b'], borderWidth: 0 }],
});
const donutOpts = { cutout: '68%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } } };

const workload = computed(() => data.value && {
    labels: data.value.people.map((p) => p.name.split(' ')[0]),
    datasets: [
        { label: 'Open', data: data.value.people.map((p) => p.open - p.overdue), backgroundColor: '#111214', borderRadius: 4 },
        { label: 'Overdue', data: data.value.people.map((p) => p.overdue), backgroundColor: '#ed1e24', borderRadius: 4 },
    ],
});
const barOpts = { plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } }, scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor } } } };
const topScore = computed(() => Math.max(1, ...(data.value?.people.map((p) => p.score) ?? [1])));
</script>

<template>
    <Head title="Dashboard" />
    <PageHeader :title="`${greeting()}`" subtitle="A live view of your team, projects and output." icon="gauge">
        <Link href="/admin/users" class="btn btn-quiet"><Icon name="user-plus" :size="16" />Register employee</Link>
        <Link href="/tasks?new=1" class="btn btn-primary"><Icon name="plus" :size="16" />Create and assign task</Link>
    </PageHeader>

    <Hint id="admin-dash" title="Your control room.">You’re notified of everything the team does (new tasks, milestones, uploads). The bell shows the latest, and the activity feed below keeps the full record. Productivity is scored from finished tasks, milestones hit, and daily notes logged.</Hint>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div v-for="t in tiles" :key="t.label" class="panel flex items-center gap-3 p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" :class="t.tone"><Icon :name="t.icon" :size="20" /></span>
            <div class="min-w-0"><p class="font-display text-xl font-bold leading-none">{{ t.value }}</p><p class="mt-1 truncate text-xs text-ink-muted">{{ t.label }}</p></div>
        </div>
    </div>

    <!-- Productivity -->
    <section class="panel mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
            <h2 class="panel-title flex items-center gap-2"><Icon name="trending-up" class="text-pine-600" />Productivity</h2>
            <div class="flex items-center gap-2"><Spinner v-if="loading" :size="16" /><div class="flex rounded-lg border border-line-strong bg-white p-0.5"><button v-for="d in [7, 14, 30, 90]" :key="d" class="rounded-md px-2.5 py-1 text-xs font-semibold transition" :class="days === d ? 'bg-pine-700 text-white' : 'text-ink-soft hover:bg-pine-50'" @click="days = d">{{ d }} days</button></div></div>
        </div>

        <div v-if="loading && !data" class="flex h-72 items-center justify-center"><ShieldLoader label="Gathering the numbers…" /></div>
        <div v-else-if="data" class="p-5" :class="{ 'opacity-60 transition': loading }">
            <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div v-for="s in [{ l: 'Tasks completed', v: data.totals.completed, i: 'circle-check' }, { l: 'Tasks created', v: data.totals.created, i: 'clipboard-list' }, { l: 'Daily notes', v: data.totals.updates, i: 'history' }, { l: 'Hours logged', v: data.totals.hours, i: 'timer' }]" :key="s.l" class="rounded-xl bg-mist px-4 py-3"><p class="flex items-center gap-1.5 text-xs text-ink-muted"><Icon :name="s.i" :size="14" />{{ s.l }}</p><p class="font-display text-xl font-bold">{{ s.v }}</p></div>
            </div>
            <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
                <div><h3 class="mb-2 text-sm font-semibold text-ink-soft">Team output over time</h3><Chart type="line" :data="timeline" :options="lineOpts" :height="260" /></div>
                <div><h3 class="mb-2 text-sm font-semibold text-ink-soft">All tasks by status</h3><Chart type="doughnut" :data="statusChart" :options="donutOpts" :height="260" /></div>
            </div>
            <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_1.4fr]">
                <div><h3 class="mb-2 text-sm font-semibold text-ink-soft">Workload per person</h3><Chart v-if="data.people.length" type="bar" :data="workload" :options="barOpts" :height="250" /><p v-else class="py-10 text-center text-sm text-ink-muted">Register employees to see workload.</p></div>
                <div>
                    <h3 class="mb-2 text-sm font-semibold text-ink-soft">Who’s getting things done</h3>
                    <div class="scroll-thin overflow-x-auto"><table class="w-full min-w-[520px] text-sm">
                        <thead><tr class="text-left text-xs text-ink-muted"><th class="pb-2 font-medium">Employee</th><th class="pb-2 text-center font-medium">Done</th><th class="pb-2 text-center font-medium">Notes</th><th class="pb-2 text-center font-medium">Hours</th><th class="pb-2 text-center font-medium">On time</th><th class="w-32 pb-2 font-medium">Score</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="(p, i) in data.people" :key="p.id">
                                <td class="py-2.5"><Link :href="`/admin/users/${p.id}`" class="flex items-center gap-2.5 font-semibold hover:text-pine-700"><Avatar :user="p" :size="28" /><span>{{ p.name }}</span><Icon v-if="i === 0 && p.score > 0" name="trophy" :size="15" class="text-brass-500" /></Link></td>
                                <td class="text-center tabular-nums">{{ p.completed }}</td><td class="text-center tabular-nums">{{ p.updates }}</td><td class="text-center tabular-nums">{{ p.hours }}</td>
                                <td class="text-center tabular-nums">{{ p.on_time_rate === null ? '—' : p.on_time_rate + '%' }}</td>
                                <td><div class="flex items-center gap-2"><div class="h-2 flex-1 overflow-hidden rounded-full bg-pine-100"><div class="h-full rounded-full bg-brass-500" :style="{ width: (p.score / topScore) * 100 + '%' }" /></div><span class="w-7 text-right text-xs font-semibold tabular-nums">{{ p.score }}</span></div></td>
                            </tr>
                        </tbody>
                    </table></div>
                    <p v-if="!data.people.length" class="py-6 text-center text-sm text-ink-muted">No employees yet.</p>
                </div>
            </div>
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_1fr]">
        <section class="space-y-6">
            <div class="panel">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="users" class="text-pine-600" />Team right now</h2></div>
                <EmptyState v-if="!team.length" icon="user-plus" title="No employees yet" text="Register your first employee to start assigning work."><Link href="/admin/users" class="btn btn-primary btn-sm">Register employee</Link></EmptyState>
                <ul v-else class="divide-y divide-line">
                    <li v-for="u in team" :key="u.id"><Link :href="`/admin/users/${u.id}`" class="flex items-center gap-3 px-5 py-3 hover:bg-paper"><Avatar :user="u" :size="36" presence /><div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold">{{ u.name }}</p><p class="truncate text-xs text-ink-muted">{{ u.is_online ? 'Online now' : `Last seen ${timeAgo(u.last_seen_at)}` }}</p></div><span class="chip bg-pine-50 text-ink-soft">{{ u.open }} open</span><span v-if="u.overdue" class="chip bg-brick-100 text-brick-500">{{ u.overdue }} overdue</span></Link></li>
                </ul>
            </div>
            <div class="panel">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="eye" class="text-brass-600" />Waiting for your review</h2></div>
                <p v-if="!review.length" class="px-5 py-6 text-sm text-ink-muted">Nothing is waiting. Tasks moved to “In review” appear here.</p>
                <ul v-else class="divide-y divide-line"><li v-for="t in review" :key="t.id"><Link :href="`/tasks/${t.id}`" class="flex items-center gap-3 px-5 py-3 hover:bg-paper"><div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold">{{ t.title }}</p><p class="text-xs text-ink-muted">{{ t.assignee?.name ?? 'Unassigned' }} · <span :class="dueInfo(t.due_date, t.status).tone">{{ dueInfo(t.due_date, t.status).text }}</span></p></div><Icon name="chevron-right" :size="16" class="text-ink-faint" /></Link></li></ul>
            </div>
        </section>

        <section class="panel self-start">
            <div class="flex items-center justify-between border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="activity" class="text-pine-600" />Everything the team does</h2><Link href="/notifications" class="text-sm font-semibold text-pine-700 hover:underline">Notifications</Link></div>
            <p v-if="!activity.length" class="px-5 py-8 text-center text-sm text-ink-muted">Activity will appear here as your team gets going.</p>
            <ul v-else class="divide-y divide-line">
                <li v-for="a in activity" :key="a.id" class="flex items-start gap-3 px-5 py-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :class="actionIcon(a.action)[1]"><Icon :name="actionIcon(a.action)[0]" :size="16" /></span>
                    <div class="min-w-0 flex-1 text-sm"><component :is="a.url ? Link : 'span'" :href="a.url" class="leading-snug hover:text-pine-700"><strong class="font-semibold">{{ a.user?.name }}</strong> {{ a.description }}</component><p class="text-xs text-ink-faint">{{ timeAgo(a.created_at) }}</p></div>
                </li>
            </ul>
        </section>
    </div>
</template>
