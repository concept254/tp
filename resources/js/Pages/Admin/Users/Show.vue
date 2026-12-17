<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Chart from '@/Components/Chart.vue';
import Modal from '@/Components/Modal.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Spinner from '@/Components/Spinner.vue';
import CredentialsModal from '@/Components/CredentialsModal.vue';
import { actionIcon } from '@/lib/icons';
import { ROLE, dueInfo, fmtDate, timeAgo } from '@/lib/format';

const props = defineProps({ person: Object, stats: Object, tasks: Array, updates: Array, daily: Array, activity: Array });
const me = computed(() => usePage().props.auth.user);

const showEdit = ref(false);
const form = useForm({ name: props.person.name, email: props.person.email, job_title: props.person.job_title ?? '', phone: props.person.phone ?? '', role: props.person.role });
const save = () => form.put(`/admin/users/${props.person.id}`, { preserveScroll: true, onSuccess: () => { showEdit.value = false; } });

const confirm = ref(null);
const busy = ref(false);
const run = () => {
    busy.value = true;
    const type = confirm.value;
    const opts = { preserveScroll: true, onFinish: () => { busy.value = false; confirm.value = null; } };
    type === 'toggle' ? router.patch(`/admin/users/${props.person.id}/toggle`, {}, opts) : router.post(`/admin/users/${props.person.id}/reset-password`, {}, opts);
};

const tiles = computed(() => [
    { label: 'Open tasks', value: props.stats.open, icon: 'list-checks', tone: 'bg-pine-100 text-pine-700' },
    { label: 'Finished', value: props.stats.done, icon: 'circle-check', tone: 'bg-moss-100 text-moss-600' },
    { label: 'Overdue', value: props.stats.overdue, icon: 'alert-triangle', tone: props.stats.overdue ? 'bg-brick-100 text-brick-500' : 'bg-pine-50 text-ink-faint' },
    { label: 'Notes logged', value: props.stats.updates, icon: 'history', tone: 'bg-brass-100 text-brass-700' },
    { label: 'Hours logged', value: props.stats.hours, icon: 'timer', tone: 'bg-brass-100 text-brass-700' },
]);

const chart = computed(() => ({
    labels: props.daily.map((d) => fmtDate(d.date, false)),
    datasets: [{ label: 'Daily notes', data: props.daily.map((d) => d.updates), backgroundColor: '#ed1e24', borderRadius: 4 }],
}));
const chartOpts = { plugins: { legend: { display: false } }, scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 7 } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#ececef' } } } };
</script>

<template>
    <Head :title="person.name" />
    <Link href="/admin/users" class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-pine-700"><Icon name="chevron-left" :size="16" />Back to team</Link>

    <section class="panel mb-6 flex flex-wrap items-center gap-5 p-5">
        <Avatar :user="person" :size="68" presence />
        <div class="min-w-[12rem] flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold">{{ person.name }}</h1>
                <span class="chip" :class="ROLE[person.role]?.cls">{{ ROLE[person.role]?.label }}</span>
                <span v-if="!person.is_active" class="chip bg-brick-100 text-brick-500"><Icon name="user-x" :size="12" />Deactivated</span>
            </div>
            <p class="mt-1 text-sm text-ink-muted">{{ person.job_title || 'No job title yet' }}</p>
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink-soft">
                <span class="flex items-center gap-1.5"><Icon name="mail" :size="15" class="text-pine-500" />{{ person.email }}</span>
                <span v-if="person.phone" class="flex items-center gap-1.5"><Icon name="phone" :size="15" class="text-pine-500" />{{ person.phone }}</span>
                <span class="flex items-center gap-1.5"><Icon name="clock" :size="15" class="text-pine-500" />{{ person.is_online ? 'Online now' : `Last seen ${timeAgo(person.last_seen_at)}` }}</span>
                <span class="flex items-center gap-1.5"><Icon name="calendar" :size="15" class="text-pine-500" />Joined {{ fmtDate(person.joined) }}</span>
            </div>
        </div>
        <div v-if="person.can_manage" class="flex flex-wrap gap-2">
            <button class="btn btn-quiet" @click="showEdit = true"><Icon name="pencil" :size="16" />Edit details</button>
            <button class="btn btn-quiet" @click="confirm = 'reset'"><Icon name="key" :size="16" />Reset password</button>
            <button v-if="person.id !== me.id" class="btn" :class="person.is_active ? 'btn-quiet hover:!border-brick-500 hover:!text-brick-500' : 'btn-brass'" @click="confirm = 'toggle'">
                <Icon :name="person.is_active ? 'power' : 'user-check'" :size="16" />{{ person.is_active ? 'Deactivate' : 'Reactivate' }}
            </button>
        </div>
    </section>

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <div v-for="t in tiles" :key="t.label" class="panel flex items-center gap-3 p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" :class="t.tone"><Icon :name="t.icon" :size="20" /></span>
            <div><div class="font-display text-2xl font-bold leading-none">{{ t.value }}</div><div class="mt-1 text-xs text-ink-muted">{{ t.label }}</div></div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="panel p-5">
                <h2 class="panel-title mb-1">Daily notes, last 14 days</h2>
                <p class="mb-3 text-sm text-ink-muted">One bar per day with the number of progress notes this person logged.</p>
                <Chart type="bar" :data="chart" :options="chartOpts" :height="190" />
            </section>

            <section class="panel overflow-hidden">
                <h2 class="panel-title border-b border-line px-5 py-4">Tasks</h2>
                <EmptyState v-if="!tasks.length" icon="clipboard-list" title="Nothing assigned yet" text="Assign a task and it will appear here with live progress." />
                <ul v-else class="divide-y divide-line">
                    <li v-for="t in tasks" :key="t.id">
                        <Link :href="`/tasks/${t.id}`" class="grid items-center gap-x-4 gap-y-1.5 px-5 py-3 hover:bg-paper sm:grid-cols-[1fr_9rem_8rem]">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold" :class="t.status === 'done' && 'text-ink-muted line-through decoration-ink-faint'">{{ t.title }}</span>
                                <span class="text-xs text-ink-muted">{{ t.project?.name ?? 'No project' }}</span>
                            </span>
                            <ProgressBar :value="t.progress" slim />
                            <span class="flex items-center justify-between gap-2 sm:justify-end">
                                <StatusBadge :status="t.status" />
                                <span class="text-xs" :class="dueInfo(t.due_date, t.status).tone">{{ dueInfo(t.due_date, t.status).text }}</span>
                            </span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>

        <div class="space-y-6">
            <section class="panel overflow-hidden">
                <h2 class="panel-title border-b border-line px-5 py-4">Latest notes</h2>
                <EmptyState v-if="!updates.length" icon="history" title="No notes yet" text="Daily progress notes show up here." />
                <ul v-else class="divide-y divide-line">
                    <li v-for="u in updates" :key="u.id" class="px-5 py-3">
                        <Link :href="`/tasks/${u.task_id}`" class="text-sm font-semibold hover:text-pine-700">{{ u.task }}</Link>
                        <p class="mt-0.5 line-clamp-3 text-sm text-ink-soft">{{ u.note }}</p>
                        <p class="mt-1 text-xs text-ink-muted">{{ timeAgo(u.created_at) }}<span v-if="u.hours"> · {{ u.hours }} h</span></p>
                    </li>
                </ul>
            </section>

            <section class="panel overflow-hidden">
                <h2 class="panel-title border-b border-line px-5 py-4">Recent activity</h2>
                <EmptyState v-if="!activity.length" icon="activity" title="No activity yet" />
                <ul v-else class="divide-y divide-line">
                    <li v-for="a in activity" :key="a.id" class="flex gap-3 px-5 py-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :class="actionIcon(a.action)[1]"><Icon :name="actionIcon(a.action)[0]" :size="16" /></span>
                        <div class="min-w-0 text-sm">
                            <component :is="a.url ? Link : 'span'" :href="a.url" class="text-ink-soft" :class="a.url && 'hover:text-pine-700'">{{ a.description }}</component>
                            <div class="text-xs text-ink-muted">{{ timeAgo(a.created_at) }}</div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </div>

    <CredentialsModal />

    <Modal :show="showEdit" title="Edit details" icon="pencil" @close="showEdit = false">
        <form id="edit-user" class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <div class="sm:col-span-2"><label class="label" for="e-name">Full name</label><input id="e-name" v-model="form.name" class="field" required /><p v-if="form.errors.name" class="error-text">{{ form.errors.name }}</p></div>
            <div class="sm:col-span-2"><label class="label" for="e-email">Email</label><input id="e-email" v-model="form.email" type="email" class="field" required /><p v-if="form.errors.email" class="error-text">{{ form.errors.email }}</p></div>
            <div><label class="label" for="e-title">Job title</label><input id="e-title" v-model="form.job_title" class="field" /></div>
            <div><label class="label" for="e-phone">Phone</label><input id="e-phone" v-model="form.phone" class="field" inputmode="tel" /></div>
            <div v-if="me.is_super_admin && person.id !== me.id" class="sm:col-span-2">
                <label class="label" for="e-role">Access level</label>
                <select id="e-role" v-model="form.role" class="field"><option value="employee">Employee</option><option value="admin">Administrator</option><option value="super_admin">Super admin</option></select>
            </div>
        </form>
        <template #footer>
            <button class="btn btn-quiet" @click="showEdit = false">Cancel</button>
            <button class="btn btn-primary" form="edit-user" type="submit" :disabled="form.processing"><Spinner v-if="form.processing" :size="16" /><Icon v-else name="check" :size="16" />Save changes</button>
        </template>
    </Modal>

    <Modal :show="!!confirm" :title="confirm === 'reset' ? 'Reset password?' : person.is_active ? 'Deactivate account?' : 'Reactivate account?'" icon="shield" @close="confirm = null">
        <p class="text-sm text-ink-soft" v-if="confirm === 'reset'">{{ person.name }}’s current password will stop working and you’ll get a new temporary one to share.</p>
        <p class="text-sm text-ink-soft" v-else-if="person.is_active">{{ person.name }} will be signed out and can’t log in until reactivated. Their work stays in the system.</p>
        <p class="text-sm text-ink-soft" v-else>{{ person.name }} will be able to sign in again.</p>
        <template #footer>
            <button class="btn btn-quiet" @click="confirm = null">Cancel</button>
            <button class="btn" :class="confirm === 'toggle' && person.is_active ? 'btn-danger' : 'btn-primary'" :disabled="busy" @click="run"><Spinner v-if="busy" :size="16" />Yes, continue</button>
        </template>
    </Modal>
</template>
