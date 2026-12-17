<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Spinner from '@/Components/Spinner.vue';
import Hint from '@/Components/Hint.vue';
import CredentialsModal from '@/Components/CredentialsModal.vue';
import { ROLE, timeAgo } from '@/lib/format';

const props = defineProps({ users: Array });
const page = usePage();
const me = computed(() => page.props.auth.user);

const q = ref('');
const filter = ref('all');
const filtered = computed(() => props.users.filter((u) => {
    if (filter.value === 'active' && !u.is_active) return false;
    if (filter.value === 'inactive' && u.is_active) return false;
    const s = q.value.trim().toLowerCase();
    return !s || [u.name, u.email, u.job_title].some((v) => (v ?? '').toLowerCase().includes(s));
}));
const counts = computed(() => ({
    all: props.users.length,
    active: props.users.filter((u) => u.is_active).length,
    inactive: props.users.filter((u) => !u.is_active).length,
}));

// Register employee
const showForm = ref(false);
const showPw = ref(true);
const form = useForm({ name: '', email: '', job_title: '', phone: '', role: 'employee', password: '', email_login: false });
const generate = () => {
    const chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789@#$%';
    const bytes = crypto.getRandomValues(new Uint32Array(12));
    form.password = Array.from(bytes, (b) => chars[b % chars.length]).join('');
    showPw.value = true;
};
const openForm = () => { form.reset(); form.clearErrors(); generate(); showForm.value = true; };
const submit = () => form.post('/admin/users', {
    preserveScroll: true,
    onSuccess: () => { showForm.value = false; form.reset(); },
});

// Activate / deactivate / reset
const busy = ref(null);
const confirming = ref(null); // { type: 'toggle'|'reset', user }
const run = () => {
    const { type, user } = confirming.value;
    busy.value = user.id;
    const url = type === 'toggle' ? `/admin/users/${user.id}/toggle` : `/admin/users/${user.id}/reset-password`;
    router[type === 'toggle' ? 'patch' : 'post'](url, {}, {
        preserveScroll: true,
        onFinish: () => { busy.value = null; confirming.value = null; },
    });
};
</script>

<template>
    <Head title="Team" />
    <PageHeader title="Team" icon="users" subtitle="Register employees, share their login details, and switch access on or off. Deactivated people are signed out straight away and their history stays intact.">
        <button class="btn btn-primary" @click="openForm"><Icon name="user-plus" :size="16" />Register employee</button>
    </PageHeader>

    <Hint id="team-intro" title="How sign-in works.">
        Each new employee gets a temporary password. They’re asked to choose their own the first time they sign in.
    </Hint>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="relative min-w-[14rem] flex-1 sm:max-w-sm">
            <Icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-faint" />
            <input v-model="q" class="field !pl-9" placeholder="Search by name, email or job title" aria-label="Search team" />
        </div>
        <div class="inline-flex rounded-field border border-line-strong bg-white p-0.5 text-sm">
            <button v-for="f in ['all', 'active', 'inactive']" :key="f" class="rounded-[0.45rem] px-3 py-1.5 font-medium capitalize transition"
                :class="filter === f ? 'bg-pine-700 text-white' : 'text-ink-soft hover:text-pine-700'" @click="filter = f">
                {{ f }} <span class="ml-0.5 text-xs opacity-70">{{ counts[f] }}</span>
            </button>
        </div>
    </div>

    <div class="panel overflow-hidden">
        <EmptyState v-if="!filtered.length" icon="users" title="No one matches that" text="Try another search or filter." />
        <ul v-else class="divide-y divide-line">
            <li v-for="u in filtered" :key="u.id" class="flex flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3.5 sm:px-5" :class="!u.is_active && 'bg-paper'">
                <Link :href="`/admin/users/${u.id}`" class="flex min-w-[14rem] flex-1 items-center gap-3">
                    <Avatar :user="u" :size="42" presence />
                    <span class="min-w-0">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="truncate font-semibold" :class="!u.is_active && 'text-ink-muted'">{{ u.name }}</span>
                            <span class="chip" :class="ROLE[u.role]?.cls">{{ ROLE[u.role]?.label }}</span>
                            <span v-if="!u.is_active" class="chip bg-brick-100 text-brick-500"><Icon name="user-x" :size="12" />Deactivated</span>
                        </span>
                        <span class="block truncate text-sm text-ink-muted">{{ u.job_title || 'No job title yet' }} · {{ u.email }}</span>
                    </span>
                </Link>

                <div class="flex items-center gap-5 text-sm text-ink-soft">
                    <span title="Open tasks" class="flex items-center gap-1.5"><Icon name="list-checks" :size="15" class="text-pine-500" />{{ u.open }}</span>
                    <span title="Finished tasks" class="flex items-center gap-1.5"><Icon name="circle-check" :size="15" class="text-moss-500" />{{ u.done }}</span>
                    <span class="hidden w-28 items-center gap-1.5 text-xs text-ink-muted md:flex"><Icon name="clock" :size="14" />{{ u.is_online ? 'Online now' : timeAgo(u.last_seen_at) }}</span>
                </div>

                <div class="flex items-center gap-1.5">
                    <Link :href="`/admin/users/${u.id}`" class="btn btn-quiet btn-sm"><Icon name="eye" :size="14" />View</Link>
                    <template v-if="u.can_manage">
                        <button class="btn btn-quiet btn-sm" :disabled="busy === u.id" title="Create a new temporary password" @click="confirming = { type: 'reset', user: u }"><Icon name="key" :size="14" />Reset</button>
                        <button v-if="u.id !== me.id" class="btn btn-sm" :disabled="busy === u.id"
                            :class="u.is_active ? 'btn-quiet hover:!border-brick-500 hover:!text-brick-500' : 'btn-brass'"
                            @click="confirming = { type: 'toggle', user: u }">
                            <Spinner v-if="busy === u.id" :size="14" />
                            <Icon v-else :name="u.is_active ? 'power' : 'user-check'" :size="14" />
                            {{ u.is_active ? 'Deactivate' : 'Reactivate' }}
                        </button>
                    </template>
                </div>
            </li>
        </ul>
    </div>

    <!-- Register -->
    <Modal :show="showForm" title="Register an employee" icon="user-plus" width="max-w-xl" @close="showForm = false">
        <form id="register" class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
            <div class="sm:col-span-2"><label class="label" for="r-name">Full name</label><input id="r-name" v-model="form.name" class="field" required autocomplete="off" /><p v-if="form.errors.name" class="error-text">{{ form.errors.name }}</p></div>
            <div class="sm:col-span-2"><label class="label" for="r-email">Work email</label><input id="r-email" v-model="form.email" type="email" class="field" required autocomplete="off" /><p v-if="form.errors.email" class="error-text">{{ form.errors.email }}</p></div>
            <div><label class="label" for="r-title">Job title</label><input id="r-title" v-model="form.job_title" class="field" placeholder="e.g. Property manager" /></div>
            <div><label class="label" for="r-phone">Phone</label><input id="r-phone" v-model="form.phone" class="field" inputmode="tel" /></div>
            <div v-if="me.is_super_admin" class="sm:col-span-2">
                <label class="label" for="r-role">Access level</label>
                <select id="r-role" v-model="form.role" class="field">
                    <option value="employee">Employee — works on assigned tasks</option>
                    <option value="admin">Administrator — manages people, projects and tasks</option>
                    <option value="super_admin">Super admin — everything, including deleting</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="r-pw">Temporary password</label>
                <div class="flex gap-2">
                    <input id="r-pw" v-model="form.password" :type="showPw ? 'text' : 'password'" class="field font-mono" minlength="8" required autocomplete="new-password" />
                    <button type="button" class="btn btn-quiet" :aria-label="showPw ? 'Hide password' : 'Show password'" @click="showPw = !showPw"><Icon :name="showPw ? 'eye-off' : 'eye'" :size="16" /></button>
                    <button type="button" class="btn btn-quiet" @click="generate"><Icon name="sparkles" :size="16" />Generate</button>
                </div>
                <p v-if="form.errors.password" class="error-text">{{ form.errors.password }}</p>
            </div>
            <label class="flex items-start gap-2.5 text-sm text-ink-soft sm:col-span-2">
                <input v-model="form.email_login" type="checkbox" class="mt-0.5 h-4 w-4 accent-brass-500" />
                <span>Email the login details too <span class="text-ink-muted">(only works once mail is set up on the server — you’ll always get a copy to share yourself)</span></span>
            </label>
        </form>
        <template #footer>
            <button class="btn btn-quiet" @click="showForm = false">Cancel</button>
            <button class="btn btn-primary" form="register" type="submit" :disabled="form.processing"><Spinner v-if="form.processing" :size="16" /><Icon v-else name="user-plus" :size="16" />Register employee</button>
        </template>
    </Modal>

    <CredentialsModal />

    <!-- Confirm -->
    <Modal :show="!!confirming" :title="confirming?.type === 'reset' ? 'Reset password?' : confirming?.user.is_active ? 'Deactivate account?' : 'Reactivate account?'" icon="shield" @close="confirming = null">
        <p class="text-sm text-ink-soft" v-if="confirming?.type === 'reset'">{{ confirming.user.name }}’s current password will stop working. You’ll get a new temporary password to share.</p>
        <p class="text-sm text-ink-soft" v-else-if="confirming?.user.is_active">{{ confirming.user.name }} will be signed out and can’t log in until you reactivate them. Their tasks, notes and files stay exactly as they are.</p>
        <p class="text-sm text-ink-soft" v-else>{{ confirming?.user.name }} will be able to sign in again with their existing password.</p>
        <template #footer>
            <button class="btn btn-quiet" @click="confirming = null">Cancel</button>
            <button class="btn" :class="confirming?.type === 'toggle' && confirming.user.is_active ? 'btn-danger' : 'btn-primary'" :disabled="busy" @click="run">
                <Spinner v-if="busy" :size="16" />Yes, {{ confirming?.type === 'reset' ? 'reset it' : confirming?.user.is_active ? 'deactivate' : 'reactivate' }}
            </button>
        </template>
    </Modal>
</template>
