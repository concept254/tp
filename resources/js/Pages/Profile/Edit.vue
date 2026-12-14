<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { ROLE, fmtDate } from '@/lib/format';

const props = defineProps({ profile: Object, stats: Object });
const info = useForm({ name: props.profile.name, job_title: props.profile.job_title ?? '', phone: props.profile.phone ?? '' });
const pw = useForm({ current_password: '', password: '', password_confirmation: '' });
const uploading = ref(false);
const pick = ref(null);
const changeAvatar = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    uploading.value = true;
    router.post('/profile/avatar', { avatar: file }, { forceFormData: true, preserveScroll: true, onFinish: () => (uploading.value = false) });
};
</script>

<template>
    <Head title="My profile" />
    <PageHeader title="My profile" subtitle="Your details are visible to your administrator and teammates." icon="user" />

    <div v-if="profile.must_change_password" class="mb-6 flex items-start gap-3 rounded-xl border border-brass-300 bg-brass-50 px-4 py-3 text-sm"><Icon name="key" class="mt-0.5 text-brass-600" /><p><strong class="font-semibold">Choose your own password.</strong> You’re signed in with a temporary one. Set a new password below to continue using the portal.</p></div>

    <div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
        <aside class="space-y-6 self-start">
            <div class="panel p-6 text-center">
                <div class="relative mx-auto w-fit"><Avatar :user="profile" :size="104" /><button class="absolute -bottom-1 -right-1 flex h-9 w-9 items-center justify-center rounded-full border-2 border-white bg-pine-700 text-white hover:bg-pine-800" aria-label="Change photo" @click="pick.click()"><Icon :name="uploading ? 'loader' : 'camera'" :spin="uploading" :size="16" /></button><input ref="pick" type="file" accept="image/*" class="hidden" @change="changeAvatar" /></div>
                <h2 class="mt-4 text-xl font-bold">{{ profile.name }}</h2>
                <p class="text-sm text-ink-muted">{{ profile.job_title || 'No job title yet' }}</p>
                <span class="chip mt-2" :class="ROLE[profile.role].cls">{{ ROLE[profile.role].label }}</span>
                <p class="mt-4 text-xs text-ink-faint">Joined {{ fmtDate(profile.joined) }}</p>
            </div>
            <div class="panel grid grid-cols-2 gap-px overflow-hidden bg-line">
                <div v-for="s in [{ l: 'Open tasks', v: stats.open, i: 'list-checks' }, { l: 'Completed', v: stats.done, i: 'circle-check' }, { l: 'Daily notes', v: stats.updates, i: 'history' }, { l: 'Hours logged', v: stats.hours, i: 'timer' }]" :key="s.l" class="bg-white p-4"><p class="flex items-center gap-1.5 text-xs text-ink-muted"><Icon :name="s.i" :size="14" />{{ s.l }}</p><p class="font-display text-xl font-bold">{{ s.v }}</p></div>
            </div>
        </aside>

        <div class="space-y-6">
            <form class="panel" @submit.prevent="info.put('/profile', { preserveScroll: true })">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="briefcase" class="text-pine-600" />Your details</h2></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="label" for="pf-name">Full name</label><input id="pf-name" v-model="info.name" class="field" required /><p v-if="info.errors.name" class="error-text">{{ info.errors.name }}</p></div>
                    <div><label class="label" for="pf-title">Job title</label><input id="pf-title" v-model="info.job_title" class="field" /></div>
                    <div><label class="label" for="pf-phone">Phone</label><input id="pf-phone" v-model="info.phone" class="field" /></div>
                    <div class="sm:col-span-2"><label class="label" for="pf-email">Email</label><input id="pf-email" :value="profile.email" class="field" disabled /><p class="mt-1 text-xs text-ink-muted">Your email is your login. Ask your administrator if it needs to change.</p></div>
                </div>
                <div class="flex justify-end border-t border-line bg-paper px-5 py-3"><button class="btn btn-primary" :disabled="info.processing"><Icon :name="info.processing ? 'loader' : 'check'" :spin="info.processing" :size="16" />Save details</button></div>
            </form>

            <form class="panel" @submit.prevent="pw.put('/profile/password', { preserveScroll: true, onSuccess: () => pw.reset() })">
                <div class="border-b border-line px-5 py-3.5"><h2 class="panel-title flex items-center gap-2"><Icon name="lock" class="text-pine-600" />Change password</h2></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="label" for="pw-cur">Current password</label><input id="pw-cur" v-model="pw.current_password" type="password" class="field" autocomplete="current-password" /><p v-if="pw.errors.current_password" class="error-text">{{ pw.errors.current_password }}</p></div>
                    <div><label class="label" for="pw-new">New password</label><input id="pw-new" v-model="pw.password" type="password" class="field" autocomplete="new-password" /><p v-if="pw.errors.password" class="error-text">{{ pw.errors.password }}</p><p v-else class="mt-1 text-xs text-ink-muted">At least 8 characters with a letter and a number.</p></div>
                    <div><label class="label" for="pw-conf">Confirm new password</label><input id="pw-conf" v-model="pw.password_confirmation" type="password" class="field" autocomplete="new-password" /></div>
                </div>
                <div class="flex justify-end border-t border-line bg-paper px-5 py-3"><button class="btn btn-primary" :disabled="pw.processing"><Icon :name="pw.processing ? 'loader' : 'key'" :spin="pw.processing" :size="16" />Update password</button></div>
            </form>
        </div>
    </div>
</template>
