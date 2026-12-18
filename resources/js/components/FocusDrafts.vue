<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Copy, FileText, Loader2, NotebookPen, RotateCcw, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface DraftItem {
    id: number;
    task_id: number;
    task_title: string | null;
    status: 'queued' | 'generating' | 'ready' | 'failed';
    content: string | null;
    error: string | null;
}

const props = defineProps<{ drafts: DraftItem[] }>();

const opened = ref<number | null>(null);
const copiedId = ref<number | null>(null);
const error = ref('');

const hasActive = computed(() => props.drafts.some((d) => d.status === 'queued' || d.status === 'generating'));

const opts = { preserveState: true, preserveScroll: true } as const;

let poll: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    poll = setInterval(() => {
        if (hasActive.value) {
            router.reload({ only: ['drafts'] });
        }
    }, 5000);
});

onUnmounted(() => {
    if (poll) clearInterval(poll);
});

async function copy(d: DraftItem) {
    await navigator.clipboard.writeText(d.content ?? '');
    copiedId.value = d.id;
    setTimeout(() => (copiedId.value = null), 1500);
}

function saveAsNote(d: DraftItem) {
    router.post(`/drafts/${d.id}/note`, {}, {
        ...opts,
        onError: (errors: Record<string, string>) => {
            error.value = errors.draft ?? 'Failed to save the note.';
        },
    });
}

function retry(d: DraftItem) {
    router.post(`/drafts/${d.id}/retry`, {}, opts);
}

function discard(d: DraftItem) {
    if (confirm('Discard this draft?')) {
        router.delete(`/drafts/${d.id}`, opts);
    }
}

const statusLabel: Record<DraftItem['status'], string> = {
    queued: 'Waiting in queue...',
    generating: 'Writing...',
    ready: 'Ready',
    failed: 'Failed',
};
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-center gap-2">
            <FileText class="h-4 w-4 text-muted-foreground" />
            <h2 class="text-sm font-semibold">AI drafts</h2>
        </div>

        <p v-if="drafts.length === 0" class="rounded-xl border border-dashed p-6 text-center text-xs text-muted-foreground">
            No drafts yet. Ask the assistant to draft some tasks, then approve its proposal.
        </p>

        <p v-if="error" class="text-xs text-red-400">{{ error }}</p>

        <div v-for="d in drafts" :key="d.id" class="space-y-2 rounded-xl border bg-card p-3">
            <div class="flex items-start justify-between gap-2">
                <p class="text-sm font-medium">{{ d.task_title ?? 'Task' }}</p>
                <span
                    class="flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="{
                        'bg-muted text-muted-foreground': d.status === 'queued' || d.status === 'generating',
                        'bg-green-500/15 text-green-400': d.status === 'ready',
                        'bg-red-500/15 text-red-400': d.status === 'failed',
                    }"
                >
                    <Loader2 v-if="d.status === 'queued' || d.status === 'generating'" class="h-3 w-3 animate-spin" />
                    {{ statusLabel[d.status] }}
                </span>
            </div>

            <template v-if="d.status === 'ready'">
                <pre
                    class="whitespace-pre-wrap font-sans text-xs leading-relaxed text-muted-foreground"
                    :class="{ 'line-clamp-4': opened !== d.id }"
                >{{ d.content }}</pre>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button @click="opened = opened === d.id ? null : d.id" class="rounded-lg border px-2.5 py-1 text-xs hover:bg-accent">
                        {{ opened === d.id ? 'Collapse' : 'Read full draft' }}
                    </button>
                    <button @click="copy(d)" class="flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs hover:bg-accent">
                        <Copy class="h-3 w-3" />
                        {{ copiedId === d.id ? 'Copied' : 'Copy' }}
                    </button>
                    <button @click="saveAsNote(d)" class="flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs hover:bg-accent">
                        <NotebookPen class="h-3 w-3" />
                        Save as note
                    </button>
                    <button @click="discard(d)" class="ml-auto text-muted-foreground hover:text-red-400" title="Discard">
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </template>

            <template v-else-if="d.status === 'failed'">
                <p class="text-xs text-red-400">{{ d.error }}</p>
                <div class="flex items-center gap-1.5">
                    <button @click="retry(d)" class="flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs hover:bg-accent">
                        <RotateCcw class="h-3 w-3" />
                        Retry
                    </button>
                    <button @click="discard(d)" class="ml-auto text-muted-foreground hover:text-red-400" title="Discard">
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </template>
        </div>
    </div>
</template>