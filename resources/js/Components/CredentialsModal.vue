<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';
import Modal from './Modal.vue';
import { toast } from '@/lib/toast';

// Shows the one-time login details the server flashes after registering a user or resetting a password.
const page = usePage();
const creds = ref(null);
watch(() => page.props.flash?.credentials, (v) => { if (v) creds.value = v; }, { immediate: true });

const copy = async () => {
    const c = creds.value;
    const text = `TEE Properties portal\nLogin: ${window.location.origin}/login\nEmail: ${c.email}\nTemporary password: ${c.password}`;
    try { await navigator.clipboard.writeText(text); toast('Login details copied.'); }
    catch (e) { toast('Couldn’t copy automatically — select the text and copy it.', 'error'); }
};
</script>
<template>
    <Modal :show="!!creds" title="Share these login details" icon="key" @close="creds = null">
        <p class="mb-3 text-sm text-ink-soft">This is the only time the password is shown. Send it to <strong>{{ creds?.name }}</strong> privately — they’ll be asked to change it at first sign-in.</p>
        <dl class="space-y-2 rounded-xl bg-pine-950 p-4 text-sm text-pine-100">
            <div class="flex justify-between gap-4"><dt class="text-pine-300">Email</dt><dd class="font-mono">{{ creds?.email }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-pine-300">Password</dt><dd class="font-mono text-brass-300">{{ creds?.password }}</dd></div>
        </dl>
        <template #footer>
            <button class="btn btn-quiet" @click="creds = null">Done</button>
            <button class="btn btn-brass" @click="copy"><Icon name="copy" :size="16" />Copy details</button>
        </template>
    </Modal>
</template>
