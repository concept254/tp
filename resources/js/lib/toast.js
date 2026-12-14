import { reactive } from 'vue';

export const toasts = reactive([]);
let id = 0;

export function toast(message, type = 'success', ms = 4200) {
    if (!message) return;
    const t = { id: ++id, message, type };
    toasts.push(t);
    setTimeout(() => dismiss(t.id), ms);
}
export const dismiss = (tid) => {
    const i = toasts.findIndex((t) => t.id === tid);
    if (i > -1) toasts.splice(i, 1);
};
export const errorMessage = (e, fallback = 'Something went wrong. Please try again.') =>
    e?.response?.data?.errors ? Object.values(e.response.data.errors).flat()[0] : e?.response?.data?.message || fallback;
