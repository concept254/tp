<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';

const form = useForm({ email: '', password: '', remember: false });
const show = ref(false);
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Sign in" />
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <section class="relative hidden overflow-hidden bg-pine-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brass-500 text-pine-950"><Icon name="building" :size="24" /></span>
                <span class="font-display text-xl font-bold">TEE Properties</span>
            </div>
            <div class="max-w-md">
                <h1 class="text-4xl font-bold leading-[1.1]">Every task, one milestone at a time.</h1>
                <p class="mt-4 text-pine-200">Plan projects, log the day’s progress, share documents and photos from site, and keep the whole team in step.</p>
                <div class="mt-10 flex items-start justify-between">
                    <template v-for="(s, i) in ['Plan', 'Site visit', 'Quotes', 'Works', 'Handover']" :key="s">
                        <div class="flex w-14 flex-col items-center gap-2 text-center">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full border-[3px]" :class="i < 3 ? 'border-brass-500 bg-brass-500 text-pine-950' : 'border-pine-500 text-pine-300'"><Icon v-if="i < 3" name="check" :size="14" /><span v-else class="text-[11px] font-bold">{{ i + 1 }}</span></span>
                            <span class="text-[11px] text-pine-200">{{ s }}</span>
                        </div>
                    </template>
                </div>
            </div>
            <p class="text-sm text-pine-300">Accounts are created by your administrator.</p>
        </section>

        <section class="flex items-center justify-center p-6 sm:p-12">
            <form class="w-full max-w-sm" @submit.prevent="submit">
                <div class="mb-8 flex items-center gap-3 lg:hidden"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-pine-900 text-brass-300"><Icon name="building" /></span><span class="font-display text-lg font-bold">TEE Properties</span></div>
                <h2 class="text-3xl font-bold">Welcome back</h2>
                <p class="mt-1.5 text-sm text-ink-muted">Sign in to see what’s on your plate today.</p>

                <div class="mt-7 space-y-4">
                    <div>
                        <label class="label" for="email">Email</label>
                        <div class="relative"><Icon name="mail" :size="17" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-faint" /><input id="email" v-model="form.email" type="email" class="field !pl-9" autocomplete="username" required autofocus /></div>
                        <p v-if="form.errors.email" class="error-text">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label class="label" for="password">Password</label>
                        <div class="relative">
                            <Icon name="lock" :size="17" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-faint" />
                            <input id="password" v-model="form.password" :type="show ? 'text' : 'password'" class="field !pl-9 !pr-10" autocomplete="current-password" required />
                            <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-ink-muted hover:text-ink" :aria-label="show ? 'Hide password' : 'Show password'" @click="show = !show"><Icon :name="show ? 'eye-off' : 'eye'" :size="17" /></button>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-ink-soft"><input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-line-strong accent-pine-700" />Keep me signed in on this device</label>
                </div>

                <button class="btn btn-primary mt-6 w-full !py-2.5" :disabled="form.processing"><Icon :name="form.processing ? 'loader' : 'log-out'" :spin="form.processing" :size="17" class="rotate-180" />{{ form.processing ? 'Signing in…' : 'Sign in' }}</button>
                <p class="mt-5 text-center text-xs text-ink-muted lg:hidden">Accounts are created by your administrator.</p>
            </form>
        </section>
    </div>
</template>
