<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCircle2, Pause, Play, RotateCcw, X } from 'lucide-vue-next';
import { computed, onUnmounted, ref } from 'vue';

interface FocusTask {
    id: number;
    title: string;
    description: string | null;
    status: string;
    importance: number;
    due_at: string | null;
    project_id: number;
    project: string;
}

const props = defineProps<{ task: FocusTask }>();

const FOCUS_SECONDS = 25 * 60;
const BREAK_SECONDS = 5 * 60;

const mode = ref<'focus' | 'break'>('focus');
const remaining = ref(FOCUS_SECONDS);
const running = ref(false);
const sessions = ref(0);
let timer: ReturnType<typeof setInterval> | null = null;

const importanceLabel: Record<number, string> = { 1: 'Low', 2: 'Medium', 3: 'High' };

const display = computed(() => {
    const m = String(Math.floor(remaining.value / 60)).padStart(2, '0');
    const s = String(remaining.value % 60).padStart(2, '0');
    return `${m}:${s}`;
});

const progress = computed(() => {
    const total = mode.value === 'focus' ? FOCUS_SECONDS : BREAK_SECONDS;
    return ((total - remaining.value) / total) * 100;
});

function tick() {
    if (remaining.value > 0) {
        remaining.value--;
        return;
    }
    // Waktu habis: ganti mode
    if (mode.value === 'focus') {
        sessions.value++;
        mode.value = 'break';
        remaining.value = BREAK_SECONDS;
    } else {
        mode.value = 'focus';
        remaining.value = FOCUS_SECONDS;
    }
}

function toggle() {
    if (running.value) {
        if (timer) clearInterval(timer);
        running.value = false;
    } else {
        timer = setInterval(tick, 1000);
        running.value = true;
    }
}

function reset() {
    if (timer) clearInterval(timer);
    running.value = false;
    mode.value = 'focus';
    remaining.value = FOCUS_SECONDS;
}

function markDone() {
    router.patch(`/tasks/${props.task.id}`, { status: 'done' }, {
        onSuccess: () => router.visit('/dashboard'),
    });
}

function formatDue(value: string | null): string {
    if (!value) return 'No deadline';
    return new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
}

onUnmounted(() => {
    if (timer) clearInterval(timer);
});
</script>

<template>
    <Head :title="`Focus — ${task.title}`" />

    <div class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-background p-6">
        <!-- Exit -->
        <Link
            :href="`/projects/${task.project_id}`"
            class="absolute right-6 top-6 flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-sm text-muted-foreground hover:bg-accent hover:text-foreground"
        >
            <X class="h-4 w-4" />
            Exit
        </Link>

        <div class="w-full max-w-xl space-y-8 text-center">
            <!-- Task info -->
            <div class="space-y-2">
                <p class="text-xs font-semibold uppercase tracking-widest text-primary">
                    {{ task.project }}
                </p>
                <h1 class="text-3xl font-bold">{{ task.title }}</h1>
                <p v-if="task.description" class="text-sm text-muted-foreground">
                    {{ task.description }}
                </p>
                <p class="text-xs text-muted-foreground">
                    Importance: {{ importanceLabel[task.importance] }} · {{ formatDue(task.due_at) }}
                </p>
            </div>

            <!-- Timer -->
            <div class="space-y-4">
                <p class="text-sm font-medium uppercase tracking-wide text-muted-foreground">
                    {{ mode === 'focus' ? 'Focus session' : 'Break time' }}
                </p>
                <p class="font-mono text-7xl font-bold tabular-nums">{{ display }}</p>

                <div class="mx-auto h-1.5 w-64 overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-primary transition-all duration-1000"
                        :style="{ width: progress + '%' }"
                    />
                </div>

                <p class="text-xs text-muted-foreground">
                    Completed sessions: {{ sessions }}
                </p>
            </div>

            <!-- Controls -->
            <div class="flex items-center justify-center gap-3">
                <button
                    @click="toggle"
                    class="flex items-center gap-2 rounded-lg bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    <Pause v-if="running" class="h-4 w-4" />
                    <Play v-else class="h-4 w-4" />
                    {{ running ? 'Pause' : 'Start' }}
                </button>

                <button
                    @click="reset"
                    class="flex items-center gap-2 rounded-lg border px-4 py-2.5 text-sm hover:bg-accent"
                >
                    <RotateCcw class="h-4 w-4" />
                    Reset
                </button>

                <button
                    @click="markDone"
                    class="flex items-center gap-2 rounded-lg border border-green-500/40 px-4 py-2.5 text-sm text-green-400 hover:bg-green-500/10"
                >
                    <CheckCircle2 class="h-4 w-4" />
                    Mark as done
                </button>
            </div>
        </div>
    </div>
</template>