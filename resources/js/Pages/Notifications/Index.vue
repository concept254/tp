<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { actionIcon } from '@/lib/icons';
import { fmtDateTime, timeAgo } from '@/lib/format';
import { refreshPulse } from '@/lib/pulse';

defineProps({ notifications: Object, unread: Number });
const open = async (n) => {
    if (!n.read) { await window.axios.post(`/notifications/${n.id}/read`); refreshPulse(); }
    if (n.url) router.visit(n.url); else router.reload({ only: ['notifications', 'unread'] });
};
const markAll = () => router.post('/notifications/read-all', {}, { preserveScroll: true, onSuccess: refreshPulse });
</script>

<template>
    <Head title="Notifications" />
    <PageHeader title="Notifications" :subtitle="unread ? `${unread} unread` : 'You’re all caught up.'" icon="bell">
        <button v-if="unread" class="btn btn-quiet" @click="markAll"><Icon name="check-check" :size="16" />Mark all as read</button>
    </PageHeader>
    <div class="panel overflow-hidden">
        <EmptyState v-if="!notifications.data.length" icon="bell" title="No notifications yet" text="Assignments, deadlines and team activity will show up here." />
        <ul v-else class="divide-y divide-line">
            <li v-for="n in notifications.data" :key="n.id">
                <button class="flex w-full items-start gap-3.5 px-5 py-3.5 text-left hover:bg-paper" :class="{ 'bg-brass-50/60': !n.read }" @click="open(n)">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" :class="actionIcon(n.action)[1]"><Icon :name="actionIcon(n.action)[0]" :size="18" /></span>
                    <span class="min-w-0 flex-1"><span class="block text-sm leading-snug" :class="n.read ? 'text-ink-soft' : 'font-semibold text-ink'">{{ n.message }}</span><span class="text-xs text-ink-muted" :title="fmtDateTime(n.created_at)">{{ timeAgo(n.created_at) }}</span></span>
                    <span v-if="!n.read" class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-brass-500" aria-label="Unread" />
                </button>
            </li>
        </ul>
    </div>
    <nav v-if="notifications.last_page > 1" class="mt-5 flex items-center justify-center gap-2"><Link v-if="notifications.prev_page_url" :href="notifications.prev_page_url" class="btn btn-quiet btn-sm"><Icon name="chevron-left" :size="15" />Newer</Link><span class="text-xs text-ink-muted">Page {{ notifications.current_page }} of {{ notifications.last_page }}</span><Link v-if="notifications.next_page_url" :href="notifications.next_page_url" class="btn btn-quiet btn-sm">Older<Icon name="chevron-right" :size="15" /></Link></nav>
</template>
