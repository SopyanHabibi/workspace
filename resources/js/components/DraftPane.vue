<script setup lang="ts">
import { Copy, Loader2, NotebookPen, Trash2 } from 'lucide-vue-next';
import TurndownService from 'turndown';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import TiptapEditor from '@/components/TiptapEditor.vue';
import { markdownToEditorHtml } from '@/lib/markdown';
import { errorMessage, sendJson } from '@/lib/http';

const props = defineProps<{
    draftId: number;
    initialContent: string;
    initialFormat: 'markdown' | 'html';
}>();

const emit = defineEmits<{
    saved: [content: string];
    dirty: [value: boolean];
    note: [];
    discard: [];
}>();

type SaveState = 'saved' | 'dirty' | 'saving' | 'error';

// Draf lama (format markdown) dikonversi sekali ke HTML saat dibuka.
// Setelah itu, semua yang disimpan selalu HTML.
const initialHtml =
    props.initialFormat === 'markdown' ? markdownToEditorHtml(props.initialContent) : props.initialContent;

const content = ref(initialHtml);
const savedContent = ref(initialHtml);
const saveState = ref<SaveState>('saved');
const saveError = ref('');
const mode = ref<'preview' | 'edit'>('preview'); // default: Preview
const copied = ref(false);

let saveTimer: ReturnType<typeof setTimeout> | null = null;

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
});

async function copy() {
    const el = document.createElement('div');
    el.innerHTML = content.value;
    await navigator.clipboard.writeText(el.textContent ?? '');
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
}

const turndown = new TurndownService({ headingStyle: 'atx', codeBlockStyle: 'fenced' });

function toMarkdown(): string {
    return turndown.turndown(content.value);
}

defineExpose({ save, toMarkdown });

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

    if (saveState.value !== 'saved') void save(); // upaya terakhir saat panel ditutup
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col">
        <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b px-3 py-1.5">
            <div class="flex items-center gap-0.5 rounded-md border p-0.5 text-xs">
                <button
                    v-for="m in (['preview', 'edit'] as const)"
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

        <div class="min-h-0 flex-1">
            <div v-if="mode === 'preview'" class="h-full overflow-y-auto px-6 py-4">
                <div class="md" v-html="content" />
            </div>
            <TiptapEditor v-else v-model="content" @save="save" />
        </div>
    </div>
</template>