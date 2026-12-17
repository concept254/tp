<script setup>
defineProps({ size: { type: Number, default: 44 }, label: String });
</script>

<template>
    <div class="inline-flex flex-col items-center gap-3" role="status">
        <svg :width="size * 1.5" :height="size" viewBox="921 19 583 385" aria-hidden="true">
            <path class="shield-a" d="M931 29H1494L1212.5 153Z" fill="#ED1E24" />
            <path class="shield-b" d="M931 68L1183 191.5V394Z" fill="#3c3c42" />
            <path class="shield-c" d="M1494 68L1242 191.5V394Z" fill="#050708" />
        </svg>
        <span v-if="label" class="text-sm text-ink-muted">{{ label }}</span>
        <span v-else class="sr-only">Loading</span>
    </div>
</template>
