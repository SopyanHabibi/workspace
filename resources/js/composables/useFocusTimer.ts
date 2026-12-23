import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

const FOCUS_SECONDS = 25 * 60;
const BREAK_SECONDS = 5 * 60;

export function useFocusTimer(taskId: number) {
    const mode = ref<'focus' | 'break'>('focus');
    const remaining = ref(FOCUS_SECONDS);
    const running = ref(false);
    const sessions = ref(0);

    let unloggedSeconds = 0; // detik fokus yang belum dicatat ke server
    let endAt = 0;
    let lastTick = 0;
    let handle: ReturnType<typeof setInterval> | null = null;

    const display = computed(() => {
        const m = String(Math.floor(remaining.value / 60)).padStart(2, '0');
        const s = String(remaining.value % 60).padStart(2, '0');

        return `${m}:${s}`;
    });

    const progress = computed(() => {
        const total = mode.value === 'focus' ? FOCUS_SECONDS : BREAK_SECONDS;

        return ((total - remaining.value) / total) * 100;
    });

    // Catat waktu fokus ke server, lalu jalankan callback
    function flushThen(next?: () => void) {
        const minutes = Math.floor(unloggedSeconds / 60);

        if (minutes < 1) {
            next?.();

            return;
        }

        unloggedSeconds -= minutes * 60;

        router.post(`/focus/${taskId}/sessions`, { minutes }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => next?.(),
        });
    }

    function tick() {
        const now = Date.now();

        if (mode.value === 'focus') {
            // Dibatasi 90 detik per tick supaya laptop yang tidur tidak menggelembungkan waktu fokus
            unloggedSeconds += Math.min((now - lastTick) / 1000, 90);
        }

        lastTick = now;

        const left = Math.round((endAt - now) / 1000);

        if (left > 0) {
            remaining.value = left;

            return;
        }

        if (mode.value === 'focus') {
            sessions.value++;
            flushThen();
            mode.value = 'break';
            remaining.value = BREAK_SECONDS;
        } else {
            mode.value = 'focus';
            remaining.value = FOCUS_SECONDS;
        }

        endAt = now + remaining.value * 1000;
    }

    function start() {
        lastTick = Date.now();
        endAt = lastTick + remaining.value * 1000;
        handle = setInterval(tick, 500);
        running.value = true;
    }

    function stop() {
        if (handle) clearInterval(handle);

        handle = null;
        running.value = false;
    }

    function toggle() {
        if (running.value) stop();
        else start();
    }

    function reset() {
        stop();
        mode.value = 'focus';
        remaining.value = FOCUS_SECONDS;
    }

    onBeforeUnmount(stop);

    return { mode, remaining, running, sessions, display, progress, toggle, reset, stop, flushThen };
}