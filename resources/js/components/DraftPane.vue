<script setup lang="ts">
import { Copy, Loader2, NotebookPen, Trash2 } from 'lucide-vue-next';
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import MarkdownView from '@/components/MarkdownView.vue';
import { errorMessage, sendJson } from '@/lib/http';

// CodeMirror baru diunduh saat editor pertama kali dibuka
const DraftEditor = defineAsyncComponent(() => import('@/components/DraftEditor.vue'));

const props = defineProps<{ draftId: number; initialContent: string }>();

const emit = defineEmits<{
    saved: [content: string];
    dirty: [value: boolean];
    note: [];
    discard: [];
}>();

type SaveState = 'saved' | 'dirty' | 'saving' | 'error';

const content = ref(props.initialContent);
const savedContent = ref(props.initialContent);
const saveState = ref<SaveState>('saved');
const saveError = ref('');
const mode = ref<'edit' | 'split' | 'preview'>('edit');
const previewText = ref(props.initialContent);
const copied = ref(false);

let saveTimer: ReturnType<typeof setTimeout> | null = null;
let previewTimer: ReturnType<typeof setTimeout> | null = null;

const saveLabel = computed(
    () =>
        ({
            saved: 'All changes saved',
            dirty: 'Unsaved changes...',
            saving: 'Saving...',
            error: saveError.value || 'Save failed',
        })[saveState.value],
);

async function save(): Promise<boolean> {
    if (saveTimer) clearTimeout(saveTimer);

    if (content.value === savedContent.value) return true;

    const snapshot = content.value;
    saveState.value = 'saving';
    saveError.value = '';

    try {
        const res = await sendJson('PATCH', `/drafts/${props.draftId}`, { content: snapshot });

        if (!res.ok) throw new Error(await errorMessage(res, 'Failed to save.'));

        savedContent.value = snapshot;
        emit('saved', snapshot);
    } catch (e) {
        saveState.value = 'error';
        saveError.value = (e as Error).message;
        emit('dirty', true);

        return false;
    }

    if (content.value !== savedContent.value) {
        // Pengguna mengetik lagi saat penyimpanan berlangsung
        saveState.value = 'dirty';
        saveTimer = setTimeout(save, 1500);
    } else {
        saveState.value = 'saved';
        emit('dirty', false);
    }

    return true;
}

watch(content, (value) => {
    saveState.value = value === savedContent.value ? 'saved' : 'dirty';
    emit('dirty', saveState.value !== 'saved');

    if (saveTimer) clearTimeout(saveTimer);

    if (value !== savedContent.value) {
        saveTimer = setTimeout(save, 1500); // simpan otomatis 1,5 detik setelah berhenti mengetik
    }

    // Preview diperbarui dengan jeda, dan tidak sama sekali saat mode Edit
    if (mode.value !== 'edit') {
        if (previewTimer) clearTimeout(previewTimer);

        previewTimer = setTimeout(() => (previewText.value = value), 200);
    }
});

watch(mode, (m) => {
    if (m !== 'edit') previewText.value = content.value;
});

async function copy() {
    await navigator.clipboard.writeText(content.value);
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
}

function warnUnsaved(e: BeforeUnloadEvent) {
    if (saveState.value !== 'saved') {
        e.preventDefault();
        e.returnValue = '';
    }
}

onMounted(() => window.addEventListener('beforeunload', warnUnsaved));

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', warnUnsaved);

    if (saveTimer) clearTimeout(saveTimer);

    if (previewTimer) clearTimeout(previewTimer);

    if (saveState.value !== 'saved') void save(); // upaya terakhir saat panel ditutup
});

defineExpose({ save });
</script>

<template>
    <div class="flex h-full min-h-0 flex-col">
        <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b px-3 py-1.5">
            <div class="flex items-center gap-0.5 rounded-md border p-0.5 text-xs">
                <button
                    v-for="m in (['edit', 'split', 'preview'] as const)"
                    :key="m"
                    @click="mode = m"
                    class="rounded px-2.5 py-1 capitalize transition-colors"
                    :class="mode === m ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                >
                    {{ m }}
                </button>
            </div>

            <div class="flex items-center gap-1 text-xs">
                <span
                    class="mr-2 flex items-center gap-1"
                    :class="saveState === 'error' ? 'text-red-400' : 'text-muted-foreground'"
                >
                    <Loader2 v-if="saveState === 'saving'" class="h-3 w-3 animate-spin" />
                    {{ saveLabel }}
                </span>
                <button v-if="saveState === 'error'" @click="save" class="rounded border px-2 py-0.5 hover:bg-accent">Retry</button>

                <button @click="copy" class="flex items-center gap-1 rounded px-2 py-1 text-muted-foreground hover:bg-accent hover:text-foreground">
                    <Copy class="h-3.5 w-3.5" />
                    {{ copied ? 'Copied' : 'Copy' }}
                </button>
                <button @click="emit('note')" class="flex items-center gap-1 rounded px-2 py-1 text-muted-foreground hover:bg-accent hover:text-foreground">
                    <NotebookPen class="h-3.5 w-3.5" />
                    Save as note
                </button>
                <button @click="emit('discard')" class="rounded p-1.5 text-muted-foreground hover:bg-red-500/10 hover:text-red-400" title="Discard draft">
                    <Trash2 class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>

        <div class="grid min-h-0 flex-1 grid-cols-1" :class="{ 'md:grid-cols-2 md:divide-x': mode === 'split' }">
            <div v-show="mode !== 'preview'" class="min-h-0 overflow-hidden">
                <DraftEditor v-model="content" @save="save" />
            </div>

            <div v-show="mode !== 'edit'" class="min-h-0 overflow-y-auto p-6">
                <div class="mx-auto max-w-3xl">
                    <MarkdownView :text="previewText" />
                </div>
            </div>
        </div>
    </div>
</template>