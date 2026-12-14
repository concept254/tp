<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Hint from '@/Components/Hint.vue';
import { todayISO } from '@/lib/format';

const props = defineProps({ tasks: Array });
const cursor = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1));
const selected = ref(todayISO());
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const title = computed(() => cursor.value.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }));

const byDay = computed(() => props.tasks.reduce((m, t) => ((m[t.due_date] ??= []).push(t), m), {}));
const cells = computed(() => {
    const first = new Date(cursor.value);
    const offset = (first.getDay() + 6) % 7; // Monday first
    const start = new Date(first.getFullYear(), first.getMonth(), 1 - offset);
    return Array.from({ length: 42 }, (_, i) => {
        const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
        return { date: iso(d), day: d.getDate(), other: d.getMonth() !== first.getMonth() };
    });
});
const step = (n) => { cursor.value = new Date(cursor.value.getFullYear(), cursor.value.getMonth() + n, 1); };
const goToday = () => { cursor.value = new Date(new Date().getFullYear(), new Date().getMonth(), 1); selected.value = todayISO(); };
const dayTasks = computed(() => byDay.value[selected.value] ?? []);
const selectedLabel = computed(() => new Date(`${selected.value}T00:00:00`).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }));
</script>

<template>
    <Head title="Calendar" />
    <PageHeader title="Calendar" subtitle="Task deadlines at a glance. Select a day to see what’s due." icon="calendar-days">
        <button class="btn btn-quiet" @click="goToday">Today</button>
        <div class="flex items-center gap-1"><button class="btn btn-quiet !p-2" aria-label="Previous month" @click="step(-1)"><Icon name="chevron-left" /></button><span class="w-40 text-center font-display font-bold">{{ title }}</span><button class="btn btn-quiet !p-2" aria-label="Next month" @click="step(1)"><Icon name="chevron-right" /></button></div>
    </PageHeader>
    <Hint id="calendar" title="Colour dots show the project.">Overdue tasks are marked in red. Tasks without a deadline don’t appear here.</Hint>

    <div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
        <div class="panel overflow-hidden">
            <div class="grid grid-cols-7 border-b border-line bg-paper text-center text-xs font-medium text-ink-muted"><span v-for="d in ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']" :key="d" class="py-2.5">{{ d }}</span></div>
            <div class="grid grid-cols-7">
                <button v-for="c in cells" :key="c.date" class="flex min-h-[4.2rem] flex-col items-stretch gap-1 border-b border-r border-line p-1.5 text-left transition hover:bg-pine-50 sm:min-h-28" :class="[c.other ? 'bg-paper/70 text-ink-faint' : '', selected === c.date ? '!bg-brass-50 ring-2 ring-inset ring-brass-500' : '']" @click="selected = c.date">
                    <span class="flex h-6 w-6 items-center justify-center self-end rounded-full text-xs font-semibold sm:self-start" :class="c.date === todayISO() ? 'bg-pine-700 text-white' : ''">{{ c.day }}</span>
                    <span class="hidden flex-col gap-1 sm:flex">
                        <span v-for="t in (byDay[c.date] ?? []).slice(0, 2)" :key="t.id" class="truncate rounded px-1.5 py-0.5 text-[11px] font-medium" :class="t.is_overdue ? 'bg-brick-100 text-brick-600' : t.status === 'done' ? 'bg-moss-100 text-moss-600 line-through' : 'bg-pine-100 text-pine-800'">{{ t.title }}</span>
                        <span v-if="(byDay[c.date] ?? []).length > 2" class="px-1 text-[11px] text-ink-muted">+{{ byDay[c.date].length - 2 }} more</span>
                    </span>
                    <span class="mt-auto flex flex-wrap gap-0.5 sm:hidden"><span v-for="t in (byDay[c.date] ?? []).slice(0, 4)" :key="t.id" class="h-1.5 w-1.5 rounded-full" :style="{ background: t.project?.color ?? '#14595e' }" /></span>
                </button>
            </div>
        </div>

        <aside class="panel self-start">
            <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title">{{ selectedLabel }}</h2><p class="text-xs text-ink-muted">{{ dayTasks.length }} task{{ dayTasks.length === 1 ? '' : 's' }} due</p></div>
            <p v-if="!dayTasks.length" class="px-5 py-8 text-center text-sm text-ink-muted">Nothing due this day.</p>
            <ul v-else class="divide-y divide-line"><li v-for="t in dayTasks" :key="t.id"><Link :href="`/tasks/${t.id}`" class="block px-5 py-3 hover:bg-paper"><p class="font-semibold" :class="{ 'line-through text-ink-muted': t.status === 'done' }">{{ t.title }}</p><div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-ink-muted"><StatusBadge :status="t.status" /><span v-if="t.project" class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full" :style="{ background: t.project.color }" />{{ t.project.name }}</span><span v-if="t.assignee">{{ t.assignee.name }}</span></div></Link></li></ul>
        </aside>
    </div>
</template>
