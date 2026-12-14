import { reactive } from 'vue';

/** Badge counts shared by the whole layout. Polled lightly; no websockets needed on shared hosting. */
export const pulse = reactive({ notifications: 0, messages: 0, team: 0 });
let timer = null;

export async function refreshPulse() {
    try {
        const { data } = await window.axios.get('/pulse');
        Object.assign(pulse, data);
    } catch (e) {
        /* offline or signed out: ignore */
    }
}

export function startPulse() {
    stopPulse();
    refreshPulse();
    timer = setInterval(() => { if (!document.hidden) refreshPulse(); }, 15000);
}
export function stopPulse() { clearInterval(timer); timer = null; }
