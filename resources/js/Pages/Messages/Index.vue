<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Spinner from '@/Components/Spinner.vue';
import Logo from '@/Components/Logo.vue';
import ShieldLoader from '@/Components/ShieldLoader.vue';
import { refreshPulse } from '@/lib/pulse';
import { fmtTime, timeAgo } from '@/lib/format';
import { toast, errorMessage } from '@/lib/toast';

const props = defineProps({ contacts: Array, team: Object, open: [String, Number] });
const people = ref(props.contacts.map((c) => ({ ...c })));
const teamInfo = ref({ ...props.team });
const active = ref(props.open ? String(props.open) : 'team');
const showThread = ref(!!props.open);
const q = ref('');
const messages = ref([]);
const loading = ref(false);
const sending = ref(false);
const body = ref('');
const scroller = ref(null);
let timer = null;

const current = computed(() => (active.value === 'team' ? { name: 'Team channel', team: true } : people.value.find((p) => String(p.id) === active.value)));
const filtered = computed(() => people.value.filter((p) => p.name.toLowerCase().includes(q.value.toLowerCase())));
const lastId = () => (messages.value.length ? messages.value[messages.value.length - 1].id : 0);
const toBottom = async () => { await nextTick(); if (scroller.value) scroller.value.scrollTop = scroller.value.scrollHeight; };

const load = async () => {
    loading.value = true; messages.value = [];
    try { messages.value = (await window.axios.get('/messages/thread', { params: { with: active.value } })).data.messages; await toBottom(); clearUnread(); }
    catch (e) { toast(errorMessage(e), 'error'); } finally { loading.value = false; }
};
const clearUnread = () => {
    if (active.value === 'team') teamInfo.value.unread = 0; else { const p = people.value.find((x) => String(x.id) === active.value); if (p) p.unread = 0; }
    refreshPulse();
};
const poll = async () => {
    if (document.hidden || loading.value) return;
    try {
        const { data } = await window.axios.get('/messages/thread', { params: { with: active.value, after: lastId() } });
        if (data.messages.length) {
            const nearBottom = scroller.value ? scroller.value.scrollHeight - scroller.value.scrollTop - scroller.value.clientHeight < 120 : true;
            messages.value.push(...data.messages.filter((m) => !messages.value.some((x) => x.id === m.id)));
            if (nearBottom) toBottom();
            clearUnread();
        }
        // lightweight unread refresh for other conversations happens via the layout pulse
    } catch (e) { /* ignore transient errors */ }
};
const select = (key) => { active.value = String(key); showThread.value = true; load(); };

const send = async () => {
    const text = body.value.trim();
    if (!text || sending.value) return;
    sending.value = true;
    try {
        const { data } = await window.axios.post('/messages', { to: active.value, body: text });
        body.value = '';
        if (!messages.value.some((m) => m.id === data.message.id)) messages.value.push(data.message);
        const now = new Date().toISOString();
        if (active.value === 'team') Object.assign(teamInfo.value, { last_message: text.slice(0, 60), last_at: now });
        else { const p = people.value.find((x) => String(x.id) === active.value); if (p) Object.assign(p, { last_message: text.slice(0, 60), last_at: now }); }
        await toBottom();
    } catch (e) { toast(errorMessage(e), 'error'); } finally { sending.value = false; }
};
const onKey = (e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } };

const dayLabel = (iso) => new Date(iso).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
const rows = computed(() => {
    const out = []; let day = '';
    messages.value.forEach((m, i) => {
        const d = new Date(m.created_at).toDateString();
        if (d !== day) { out.push({ divider: dayLabel(m.created_at), key: `d${m.id}` }); day = d; }
        const prev = messages.value[i - 1];
        out.push({ ...m, key: m.id, first: !prev || prev.sender.id !== m.sender.id || new Date(prev.created_at).toDateString() !== d });
    });
    return out;
});

onMounted(() => { load(); timer = setInterval(poll, 4000); });
onBeforeUnmount(() => clearInterval(timer));
watch(active, () => (body.value = ''));
</script>

<template>
    <Head title="Messages" />
    <div class="panel grid h-[calc(100vh-7.5rem)] min-h-[28rem] overflow-hidden lg:grid-cols-[20rem_1fr]">
        <!-- Conversations -->
        <aside class="flex min-h-0 flex-col border-r border-line" :class="showThread ? 'hidden lg:flex' : 'flex'">
            <div class="border-b border-line p-4"><h1 class="mb-3 flex items-center gap-2 text-xl font-bold"><Icon name="message-square" class="text-pine-600" />Messages</h1><div class="relative"><Icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-faint" /><input v-model="q" class="field !pl-9" placeholder="Find a colleague" aria-label="Find a colleague" /></div></div>
            <div class="scroll-thin min-h-0 flex-1 overflow-y-auto p-2">
                <button class="flex w-full items-center gap-3 rounded-xl p-2.5 text-left transition" :class="active === 'team' ? 'bg-pine-50' : 'hover:bg-paper'" @click="select('team')">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-pine-950"><Logo variant="mark" on-dark class="h-4 w-auto" /></span>
                    <span class="min-w-0 flex-1"><span class="flex items-center justify-between"><span class="font-semibold">Team channel</span><span v-if="teamInfo.last_at" class="text-[11px] text-ink-faint">{{ timeAgo(teamInfo.last_at) }}</span></span><span class="block truncate text-xs text-ink-muted">{{ teamInfo.last_message ?? 'Everyone is here' }}</span></span>
                    <span v-if="teamInfo.unread" class="rounded-full bg-brass-500 px-1.5 text-[11px] font-bold text-white">{{ teamInfo.unread }}</span>
                </button>
                <p class="px-3 pb-1 pt-4 text-xs font-medium text-ink-muted">Direct messages</p>
                <button v-for="p in filtered" :key="p.id" class="flex w-full items-center gap-3 rounded-xl p-2.5 text-left transition" :class="active === String(p.id) ? 'bg-pine-50' : 'hover:bg-paper'" @click="select(p.id)">
                    <Avatar :user="p" :size="40" presence />
                    <span class="min-w-0 flex-1"><span class="flex items-center justify-between gap-2"><span class="truncate font-semibold">{{ p.name }}</span><span v-if="p.last_at" class="shrink-0 text-[11px] text-ink-faint">{{ timeAgo(p.last_at) }}</span></span><span class="block truncate text-xs text-ink-muted">{{ p.last_message ?? p.job_title ?? 'Say hello' }}</span></span>
                    <span v-if="p.unread" class="rounded-full bg-brass-500 px-1.5 text-[11px] font-bold text-white">{{ p.unread }}</span>
                </button>
                <p v-if="!filtered.length" class="px-3 py-6 text-center text-sm text-ink-muted">No one found.</p>
            </div>
        </aside>

        <!-- Thread -->
        <section class="flex min-h-0 flex-col" :class="showThread ? 'flex' : 'hidden lg:flex'">
            <header class="flex items-center gap-3 border-b border-line px-4 py-3">
                <button class="btn btn-ghost !p-1.5 lg:hidden" aria-label="Back to conversations" @click="showThread = false"><Icon name="chevron-left" /></button>
                <span v-if="current?.team" class="flex h-10 w-10 items-center justify-center rounded-xl bg-pine-950"><Logo variant="mark" on-dark class="h-4 w-auto" /></span><Avatar v-else :user="current" :size="40" presence />
                <div class="min-w-0"><p class="truncate font-bold">{{ current?.name }}</p><p class="truncate text-xs text-ink-muted">{{ current?.team ? 'Everyone in the company can read and post here' : current?.is_online ? 'Online now' : current?.job_title ?? 'Direct message' }}</p></div>
            </header>
            <div ref="scroller" class="scroll-thin min-h-0 flex-1 space-y-1 overflow-y-auto bg-mist/60 px-4 py-4">
                <div v-if="loading" class="flex h-full items-center justify-center"><ShieldLoader :size="36" label="Loading conversation" /></div>
                <div v-else-if="!rows.length" class="flex h-full flex-col items-center justify-center text-center text-sm text-ink-muted"><span class="mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-pine-500"><Icon name="message-plus" :size="26" /></span>No messages yet. Start the conversation.</div>
                <template v-else v-for="r in rows" :key="r.key">
                    <p v-if="r.divider" class="py-3 text-center text-xs font-medium text-ink-muted">{{ r.divider }}</p>
                    <div v-else class="flex gap-2.5" :class="[r.mine ? 'flex-row-reverse' : '', r.first ? 'pt-2' : '']">
                        <span class="w-7 shrink-0"><Avatar v-if="r.first && !r.mine" :user="r.sender" :size="28" /></span>
                        <div class="max-w-[78%]"><p v-if="r.first && !r.mine && current?.team" class="mb-0.5 text-xs font-semibold text-ink-soft">{{ r.sender.name }}</p><p class="whitespace-pre-wrap break-words rounded-2xl px-3.5 py-2 text-sm leading-relaxed" :class="r.mine ? 'rounded-br-md bg-pine-700 text-white' : 'rounded-bl-md bg-white text-ink'">{{ r.body }}</p><p class="mt-0.5 px-1 text-[10px] text-ink-faint" :class="r.mine ? 'text-right' : ''">{{ fmtTime(r.created_at) }}</p></div>
                    </div>
                </template>
            </div>
            <form class="flex items-end gap-2 border-t border-line p-3" @submit.prevent="send">
                <textarea v-model="body" rows="1" class="field max-h-32 min-h-[2.6rem] resize-none" :placeholder="current?.team ? 'Message the whole team' : `Message ${current?.name ?? ''}`" aria-label="Write a message" @keydown="onKey" />
                <button class="btn btn-primary !px-3.5 !py-2.5" :disabled="!body.trim() || sending" aria-label="Send message"><Icon :name="sending ? 'loader' : 'send'" :spin="sending" :size="18" /></button>
            </form>
        </section>
    </div>
</template>
