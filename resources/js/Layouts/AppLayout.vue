<script setup>
import Logo from '@/Components/Logo.vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Spinner from '@/Components/Spinner.vue';
import Toasts from '@/Components/Toasts.vue';
import { pulse, startPulse, stopPulse, refreshPulse } from '@/lib/pulse';
import { toast, errorMessage } from '@/lib/toast';
import { actionIcon } from '@/lib/icons';
import { timeAgo, ROLE } from '@/lib/format';

const page = usePage();
const user = computed(() => page.props.auth.user);
const menuOpen = ref(false);
const navigating = ref(false);
const bellOpen = ref(false);
const userOpen = ref(false);
const feed = ref({ items: [], unread: 0 });
const feedLoading = ref(false);

const nav = computed(() => {
    const main = [
        { label: 'Dashboard', icon: 'layout-dashboard', href: '/dashboard', match: '/dashboard' },
        { label: user.value.is_admin ? 'All tasks' : 'My tasks', icon: 'list-checks', href: '/tasks', match: '/tasks' },
        { label: 'Projects', icon: 'folder-kanban', href: '/projects', match: '/projects' },
        { label: 'Calendar', icon: 'calendar-days', href: '/calendar', match: '/calendar' },
        { label: 'Messages', icon: 'message-square', href: '/messages', match: '/messages', badge: pulse.messages },
    ];
    const admin = user.value.is_admin ? [{ label: 'Team', icon: 'users', href: '/admin/users', match: '/admin/users' }] : [];
    return { main, admin };
});
const isActive = (m) => page.url === m || page.url.startsWith(m + '/') || page.url.startsWith(m + '?');

// Page-load feedback: a small spinner in the top bar while the next page is fetched.
const offs = [];
onMounted(() => {
    offs.push(router.on('start', () => (navigating.value = true)), router.on('finish', () => { navigating.value = false; menuOpen.value = false; }));
    startPulse();
});
onBeforeUnmount(() => { offs.forEach((off) => off()); stopPulse(); });

watch(() => page.props.flash, (f) => {
    if (f?.success) toast(f.success);
    if (f?.error) toast(f.error, 'error');
}, { immediate: true, deep: true });

const openBell = async () => {
    bellOpen.value = !bellOpen.value;
    userOpen.value = false;
    if (!bellOpen.value) return;
    feedLoading.value = true;
    try { feed.value = (await window.axios.get('/notifications/feed')).data; pulse.notifications = feed.value.unread; }
    catch (e) { toast(errorMessage(e), 'error'); } finally { feedLoading.value = false; }
};
const openItem = async (n) => {
    bellOpen.value = false;
    if (!n.read) { window.axios.post(`/notifications/${n.id}/read`).then(refreshPulse); }
    if (n.url) router.visit(n.url);
};
const markAll = async () => { await window.axios.post('/notifications/read-all'); feed.value.items.forEach((n) => (n.read = true)); pulse.notifications = 0; };
const close = (e) => { if (!e.target.closest('[data-pop]')) { bellOpen.value = false; userOpen.value = false; } };
onMounted(() => document.addEventListener('click', close));
onBeforeUnmount(() => document.removeEventListener('click', close));
const logout = () => router.post('/logout');
</script>

<template>
    <div class="min-h-screen lg:flex">
        <!-- Sidebar -->
        <div v-if="menuOpen" class="fixed inset-0 z-30 bg-pine-950/50 lg:hidden" @click="menuOpen = false" />
        <aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col overflow-hidden bg-pine-950 text-pine-100 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0" :class="menuOpen ? 'translate-x-0' : '-translate-x-full'">
            <Logo variant="mark" on-dark class="pointer-events-none absolute -bottom-8 -right-16 w-72 opacity-[0.07]" />
            <Link href="/dashboard" class="relative flex items-center gap-3 px-5 pb-4 pt-6" aria-label="TEE Properties home">
                <Logo variant="mark" on-dark class="h-9 w-auto shrink-0" />
                <div class="leading-none"><p class="font-display text-[1.65rem] font-extrabold tracking-tight text-brass-500">TEE</p><p class="mt-1 text-[10px] font-semibold tracking-[0.26em] text-pine-200">PROPERTIES</p></div>
            </Link>
            <nav class="scroll-thin relative flex-1 space-y-1 overflow-y-auto px-3 py-3" aria-label="Main">
                <Link v-for="item in nav.main" :key="item.href" :href="item.href" class="group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition" :class="isActive(item.match) ? 'bg-pine-800 text-white' : 'text-pine-200 hover:bg-pine-800/60 hover:text-white'">
                    <span v-if="isActive(item.match)" class="absolute -left-3 top-2 h-6 w-1 rounded-r bg-brass-500" />
                    <Icon :name="item.icon" :class="isActive(item.match) ? 'text-brass-300' : 'text-pine-300 group-hover:text-brass-300'" />
                    <span class="flex-1">{{ item.label }}</span>
                    <span v-if="item.badge" class="rounded-full bg-brass-500 px-1.5 text-[11px] font-bold text-white">{{ item.badge }}</span>
                </Link>
                <template v-if="nav.admin.length">
                    <p class="px-3 pb-1 pt-5 text-xs font-medium text-pine-300/80">Administration</p>
                    <Link v-for="item in nav.admin" :key="item.href" :href="item.href" class="group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition" :class="isActive(item.match) ? 'bg-pine-800 text-white' : 'text-pine-200 hover:bg-pine-800/60 hover:text-white'">
                        <span v-if="isActive(item.match)" class="absolute -left-3 top-2 h-6 w-1 rounded-r bg-brass-500" />
                        <Icon :name="item.icon" :class="isActive(item.match) ? 'text-brass-300' : 'text-pine-300 group-hover:text-brass-300'" /><span>{{ item.label }}</span>
                    </Link>
                </template>
            </nav>
            <div class="border-t border-pine-800 p-3">
                <Link href="/profile" class="flex items-center gap-3 rounded-lg p-2 hover:bg-pine-800/60">
                    <Avatar :user="user" :size="36" />
                    <span class="min-w-0 leading-tight"><span class="block truncate text-sm font-semibold text-white">{{ user.name }}</span><span class="block truncate text-xs text-pine-300">{{ user.job_title || ROLE[user.role].label }}</span></span>
                </Link>
            </div>
        </aside>

        <!-- Main -->
        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b border-line bg-mist/90 px-4 backdrop-blur sm:px-6">
                <button class="btn btn-ghost !p-2 lg:hidden" aria-label="Open menu" @click="menuOpen = true"><Icon name="menu" :size="22" /></button>
                <Spinner v-if="navigating" :size="18" />
                <div class="flex-1" />
                <Link href="/tasks?new=1" class="btn btn-brass btn-sm"><Icon name="plus" :size="16" /><span class="hidden sm:inline">New task</span></Link>

                <div class="relative" data-pop>
                    <button class="btn btn-ghost relative !p-2" aria-label="Notifications" @click.stop="openBell">
                        <Icon name="bell" :size="21" />
                        <span v-if="pulse.notifications" class="absolute right-0.5 top-0.5 flex min-w-[17px] items-center justify-center rounded-full bg-brick-500 px-1 text-[10px] font-bold leading-[17px] text-white">{{ pulse.notifications > 99 ? '99+' : pulse.notifications }}</span>
                    </button>
                    <div v-if="bellOpen" class="absolute right-0 top-11 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-line bg-white" style="box-shadow: 0 18px 40px -12px rgb(14 59 63 / .35)">
                        <div class="flex items-center justify-between border-b border-line px-4 py-3"><h3 class="font-bold">Notifications</h3><button class="text-xs font-semibold text-pine-700 hover:underline" @click="markAll">Mark all read</button></div>
                        <div class="scroll-thin max-h-96 overflow-y-auto">
                            <div v-if="feedLoading" class="space-y-3 p-4"><div v-for="i in 3" :key="i" class="skeleton h-10" /></div>
                            <p v-else-if="!feed.items.length" class="px-4 py-8 text-center text-sm text-ink-muted">You’re all caught up.</p>
                            <button v-for="n in feed.items" :key="n.id" class="flex w-full items-start gap-3 px-4 py-3 text-left hover:bg-pine-50" :class="{ 'bg-brass-50/60': !n.read }" @click="openItem(n)">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :class="actionIcon(n.action)[1]"><Icon :name="actionIcon(n.action)[0]" :size="16" /></span>
                                <span class="min-w-0 flex-1"><span class="block text-sm leading-snug text-ink">{{ n.message }}</span><span class="text-xs text-ink-muted">{{ timeAgo(n.created_at) }}</span></span>
                            </button>
                        </div>
                        <Link href="/notifications" class="block border-t border-line px-4 py-2.5 text-center text-sm font-semibold text-pine-700 hover:bg-pine-50" @click="bellOpen = false">See all notifications</Link>
                    </div>
                </div>

                <div class="relative" data-pop>
                    <button class="flex items-center gap-1.5 rounded-lg p-1 hover:bg-pine-100" aria-label="Account menu" @click.stop="userOpen = !userOpen; bellOpen = false"><Avatar :user="user" :size="30" /><Icon name="chevron-down" :size="15" class="text-ink-muted" /></button>
                    <div v-if="userOpen" class="absolute right-0 top-11 w-56 overflow-hidden rounded-2xl border border-line bg-white py-1.5" style="box-shadow: 0 18px 40px -12px rgb(14 59 63 / .35)">
                        <div class="border-b border-line px-4 py-2.5"><p class="truncate text-sm font-semibold">{{ user.name }}</p><p class="truncate text-xs text-ink-muted">{{ user.email }}</p></div>
                        <Link href="/profile" class="flex items-center gap-2.5 px-4 py-2.5 text-sm hover:bg-pine-50" @click="userOpen = false"><Icon name="user" :size="17" class="text-pine-600" />My profile</Link>
                        <button class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm hover:bg-pine-50" @click="logout"><Icon name="log-out" :size="17" class="text-pine-600" />Sign out</button>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1280px] px-4 py-6 sm:px-6 lg:py-8"><slot /></main>
        </div>
        <Toasts />
    </div>
</template>
