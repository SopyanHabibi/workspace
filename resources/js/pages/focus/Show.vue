<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Circle,
    FileText,
    NotebookPen,
    Pause,
    Play,
    Plus,
    RotateCcw,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, onUnmounted, ref } from 'vue';
import FocusAssistant from '@/components/FocusAssistant.vue';
import FocusDrafts from '@/components/FocusDrafts.vue';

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

interface NoteItem {
    id: number;
    title: string;
    content: string | null;
}

interface DocItem {
    id: number;
    original_name: string;
    size_formatted: string;
}

interface ChecklistItem {
    id: number;
    title: string;
    is_done: boolean;
}

interface ChatMessage {
    id: number;
    role: 'user' | 'assistant';
    content: string;
    proposal: any | null;
}

interface DraftItem {
    id: number;
    task_id: number;
    task_title: string | null;
    status: 'queued' | 'generating' | 'ready' | 'failed';
    content: string | null;
    error: string | null;
}

const props = defineProps<{
    task: FocusTask;
    notes: NoteItem[];
    messages: ChatMessage[];
    aiEnabled: boolean;
    documents: DocItem[];
    checklist: ChecklistItem[];
    focusMinutes: number;
    drafts: DraftItem[];
}>();

const FOCUS_SECONDS = 25 * 60;
const BREAK_SECONDS = 5 * 60;

const mode = ref<'focus' | 'break'>('focus');
const tab = ref<'context' | 'assistant' | 'drafts'>('context');
const readyDrafts = computed(() => props.drafts.filter((d) => d.status === 'ready').length);
const activeDrafts = computed(() => props.drafts.some((d) => d.status === 'queued' || d.status === 'generating'));
const remaining = ref(FOCUS_SECONDS);
const running = ref(false);
const sessions = ref(0);
const unloggedSeconds = ref(0); // detik fokus yang belum dicatat ke server
let timer: ReturnType<typeof setInterval> | null = null;

const opts = { preserveState: true, preserveScroll: true } as const;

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

const checklistDone = computed(() => props.checklist.filter((c) => c.is_done).length);

function formatMinutes(min: number): string {
    if (min < 60) return `${min} min`;
    return `${Math.floor(min / 60)} h ${min % 60} min`;
}

// Catat waktu fokus ke server, lalu jalankan callback
function flushThen(next?: () => void) {
    const minutes = Math.floor(unloggedSeconds.value / 60);
    if (minutes < 1) {
        next?.();
        return;
    }
    unloggedSeconds.value = 0;
    router.post(`/focus/${props.task.id}/sessions`, { minutes }, {
        ...opts,
        onFinish: () => next?.(),
    });
}

function tick() {
    if (remaining.value > 0) {
        remaining.value--;
        if (mode.value === 'focus') unloggedSeconds.value++;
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

function stopTimer() {
    if (timer) clearInterval(timer);
    running.value = false;
}

function exit() {
    stopTimer();
    flushThen(() => router.visit(`/projects/${props.task.project_id}`));
}

function markDone() {
    stopTimer();
    flushThen(() => {
        router.patch(`/tasks/${props.task.id}`, { status: 'done' }, {
            onSuccess: () => router.visit('/dashboard'),
        });
    });
}

// Checklist
const itemForm = useForm({ title: '' });

function addItem() {
    if (!itemForm.title.trim()) return;
    itemForm.post(`/focus/${props.task.id}/checklist`, {
        ...opts,
        onSuccess: () => itemForm.reset(),
    });
}

function toggleItem(item: ChecklistItem) {
    router.patch(`/checklist/${item.id}`, {}, opts);
}

function removeItem(item: ChecklistItem) {
    router.delete(`/checklist/${item.id}`, opts);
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

    <div class="fixed inset-0 z-50 overflow-y-auto bg-background">
        <!-- Exit -->
        <button
            type="button"
            @click="exit"
            class="absolute right-6 top-6 flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-sm text-muted-foreground hover:bg-accent hover:text-foreground"
        >
            <X class="h-4 w-4" />
            Exit
        </button>

        <div class="mx-auto grid min-h-full w-full max-w-5xl gap-8 p-6 pt-20 lg:grid-cols-5">
            <!-- Kiri: timer -->
            <div class="space-y-8 text-center lg:col-span-3 lg:pt-8">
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
                        Sessions this visit: {{ sessions }} · Total focus on this task:
                        {{ formatMinutes(focusMinutes) }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="toggle"
                        class="flex items-center gap-2 rounded-lg bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                    >
                        <Pause v-if="running" class="h-4 w-4" />
                        <Play v-else class="h-4 w-4" />
                        {{ running ? 'Pause' : 'Start' }}
                    </button>

                    <button
                        type="button"
                        @click="reset"
                        class="flex items-center gap-2 rounded-lg border px-4 py-2.5 text-sm hover:bg-accent"
                    >
                        <RotateCcw class="h-4 w-4" />
                        Reset
                    </button>

                    <button
                        type="button"
                        @click="markDone"
                        class="flex items-center gap-2 rounded-lg border border-green-500/40 px-4 py-2.5 text-sm text-green-400 hover:bg-green-500/10"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        Mark as done
                    </button>
                </div>
            </div>

            <!-- Kanan: tab konteks, assistant & drafts -->
            <div class="space-y-4 lg:col-span-2">
                <div class="flex gap-1 rounded-lg border bg-card p-1">
                    <button
                        v-for="t in (['context', 'assistant', 'drafts'] as const)"
                        :key="t"
                        type="button"
                        @click="tab = t"
                        class="flex flex-1 items-center justify-center gap-1.5 rounded-md px-3 py-1.5 text-sm capitalize transition-colors"
                        :class="tab === t ? 'bg-primary font-medium text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                    >
                        {{ t }}
                        <span v-if="t === 'drafts' && readyDrafts" class="rounded-full bg-green-500/20 px-1.5 text-xs text-green-400">
                            {{ readyDrafts }}
                        </span>
                        <span v-if="t === 'drafts' && activeDrafts" class="h-1.5 w-1.5 animate-pulse rounded-full bg-primary" />
                    </button>
                </div>

                <div v-show="tab === 'context'" class="space-y-4">
                    <!-- Checklist -->
                    <div class="rounded-xl border bg-card p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold">Checklist</h2>
                            <span class="text-xs text-muted-foreground">
                                {{ checklistDone }}/{{ checklist.length }}
                            </span>
                        </div>

                        <p v-if="checklist.length === 0" class="text-xs text-muted-foreground">
                            Break this task into small steps.
                        </p>

                        <ul class="space-y-1.5">
                            <li v-for="c in checklist" :key="c.id" class="group flex items-center gap-2">
                                <button type="button" @click="toggleItem(c)" class="shrink-0">
                                    <CheckCircle2 v-if="c.is_done" class="h-4 w-4 text-green-500" />
                                    <Circle v-else class="h-4 w-4 text-muted-foreground" />
                                </button>
                                <span
                                    class="flex-1 text-sm"
                                    :class="{ 'text-muted-foreground line-through': c.is_done }"
                                >
                                    {{ c.title }}
                                </span>
                                <button
                                    type="button"
                                    @click="removeItem(c)"
                                    class="shrink-0 text-muted-foreground opacity-0 transition-opacity hover:text-red-400 group-hover:opacity-100"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </li>
                        </ul>

                        <div class="flex gap-2">
                            <input
                                v-model="itemForm.title"
                                placeholder="Add a step..."
                                class="flex-1 rounded-lg border bg-transparent px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                                @keydown.enter="addItem"
                            />
                            <button
                                type="button"
                                @click="addItem"
                                class="flex items-center rounded-lg bg-primary px-3 text-primary-foreground hover:bg-primary/90"
                            >
                                <Plus class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="rounded-xl border bg-card p-4 space-y-2">
                        <div class="flex items-center gap-2">
                            <NotebookPen class="h-4 w-4 text-muted-foreground" />
                            <h2 class="text-sm font-semibold">Linked notes</h2>
                        </div>
                        <p v-if="notes.length === 0" class="text-xs text-muted-foreground">
                            No notes linked to this task.
                        </p>
                        <a
                            v-for="n in notes"
                            :key="n.id"
                            :href="`/notes/${n.id}`"
                            target="_blank"
                            class="block rounded-lg border p-2.5 hover:bg-accent"
                        >
                            <p class="text-sm font-medium">{{ n.title }}</p>
                            <p v-if="n.content" class="line-clamp-2 text-xs text-muted-foreground">
                                {{ n.content }}
                            </p>
                        </a>
                    </div>

                    <!-- Documents -->
                    <div class="rounded-xl border bg-card p-4 space-y-2">
                        <div class="flex items-center gap-2">
                            <FileText class="h-4 w-4 text-muted-foreground" />
                            <h2 class="text-sm font-semibold">Related documents</h2>
                        </div>
                        <p v-if="documents.length === 0" class="text-xs text-muted-foreground">
                            No documents attached to this task.
                        </p>
                        <a
                            v-for="d in documents"
                            :key="d.id"
                            :href="`/documents/${d.id}/preview`"
                            target="_blank"
                            class="flex items-center justify-between rounded-lg border p-2.5 hover:bg-accent"
                        >
                            <span class="truncate text-sm">{{ d.original_name }}</span>
                            <span class="ml-2 shrink-0 text-xs text-muted-foreground">{{ d.size_formatted }}</span>
                        </a>
                    </div>
                </div>

                <FocusAssistant
                    v-show="tab === 'assistant'"
                    :project-id="task.project_id"
                    :task-id="task.id"
                    :messages="messages"
                    :enabled="aiEnabled"
                    @approved="tab = 'drafts'"
                />

                <FocusDrafts v-show="tab === 'drafts'" :drafts="drafts" />
            </div>
        </div>
    </div>
</template>