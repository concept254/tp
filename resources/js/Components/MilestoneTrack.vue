<script setup>
/**
 * The signature element: a measured line, like a surveyor's route, with a node per milestone.
 * The brass fill runs up to the last finished milestone.
 */
import { computed } from 'vue';
import Icon from './Icon.vue';
import { fmtDate } from '@/lib/format';

const props = defineProps({ milestones: { type: Array, default: () => [] }, progress: { type: Number, default: 0 }, compact: Boolean });
const total = computed(() => props.milestones.length);
const lastDone = computed(() => props.milestones.reduce((n, m, i) => (m.is_done ? i + 1 : n), 0));
const fillPct = computed(() => (total.value <= 1 ? 0 : Math.max(0, ((lastDone.value - 1) / (total.value - 1)) * 100)));
const inset = computed(() => `${50 / Math.max(total.value, 1)}%`);
</script>
<template>
    <div v-if="!total" class="flex items-center gap-3 text-sm text-ink-muted">
        <div class="h-1.5 flex-1 rounded-full bg-pine-100"><div class="h-full rounded-full bg-brass-500 transition-all" :style="{ width: progress + '%' }" /></div>
        <span class="font-semibold tabular-nums text-ink-soft">{{ progress }}%</span>
    </div>
    <div v-else class="scroll-thin overflow-x-auto pb-1">
        <div class="relative flex" :style="{ minWidth: total * (compact ? 44 : 92) + 'px' }">
            <div class="absolute top-[15px] h-[3px] rounded-full bg-pine-100" :style="{ left: inset, right: inset }">
                <div class="track-fill h-full rounded-full bg-brass-500" :style="{ width: fillPct + '%' }" />
            </div>
            <div v-for="(m, i) in milestones" :key="m.id" class="relative z-10 flex flex-1 flex-col items-center">
                <span class="flex h-[33px] w-[33px] items-center justify-center rounded-full border-[3px] transition" :class="m.is_done ? 'border-brass-500 bg-brass-500 text-pine-950' : 'border-pine-200 bg-white text-ink-faint'">
                    <Icon v-if="m.is_done" name="check" :size="15" />
                    <span v-else class="text-[11px] font-bold">{{ i + 1 }}</span>
                </span>
                <span v-if="!compact" class="mt-2 max-w-[92px] px-1 text-center text-[11px] leading-tight" :class="m.is_done ? 'text-ink-soft' : 'text-ink-muted'">
                    {{ m.title }}<span v-if="m.due_date && !m.is_done" class="block text-ink-faint">{{ fmtDate(m.due_date, false) }}</span>
                </span>
            </div>
        </div>
    </div>
</template>
