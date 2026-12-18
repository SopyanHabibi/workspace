<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Send, Sparkles, Trash2 } from 'lucide-vue-next';
import { nextTick, onMounted, ref, watch } from 'vue';

interface ChatMessage {
    id: number;
    role: 'user' | 'assistant';
    content: string;
}

const props = defineProps<{
    projectId: number;
    taskId: number;
    messages: ChatMessage[];
    enabled: boolean;
}>();

const input = ref('');
const pending = ref<string | null>(null);
const error = ref('');
const scroller = ref<HTMLElement | null>(null);

const suggestions = [
    'Apa yang perlu kuselesaikan di task ini?',
    'Buatkan kerangka isi untuk task ini',
    'Setelah ini sebaiknya kukerjakan apa?',
];

async function scrollDown() {
    await nextTick();
    scroller.value?.scrollTo({ top: scroller.value.scrollHeight });
}

function send(text?: string) {
    const message = (text ?? input.value).trim();

    if (!message || pending.value) return;

    pending.value = message;
    error.value = '';
    input.value = '';
    scrollDown();

    router.post(
        `/projects/${props.projectId}/assistant`,
        { message, task_id: props.taskId },
        {
            preserveState: true,
            preserveScroll: true,
            onError: (errors: Record<string, string>) => {
                error.value = errors.message ?? 'Failed to get a reply.';
                input.value = message; // kembalikan teks supaya tidak perlu mengetik ulang
            },
            onFinish: () => {
                pending.value = null;
                scrollDown();
            },
        },
    );
}

function clearChat() {
    if (confirm('Clear this conversation?')) {
        router.delete(`/projects/${props.projectId}/assistant`, {
            preserveState: true,
            preserveScroll: true,
        });
    }
}

watch(() => props.messages.length, scrollDown);
onMounted(scrollDown);
</script>

<template>
    <div class="flex h-[65vh] flex-col rounded-xl border bg-card">
        <div class="flex items-center justify-between border-b px-4 py-3">
            <div class="flex items-center gap-2">
                <Sparkles class="h-4 w-4 text-primary" />
                <h2 class="text-sm font-semibold">Project assistant</h2>
            </div>
            <button
                v-if="messages.length"
                @click="clearChat"
                class="text-muted-foreground hover:text-red-400"
                title="Clear conversation"
            >
                <Trash2 class="h-4 w-4" />
            </button>
        </div>

        <div v-if="!enabled" class="flex flex-1 items-center justify-center p-6 text-center text-sm text-muted-foreground">
            The AI assistant is not active. Add an API key in the .env file to enable it.
        </div>

        <template v-else>
            <div ref="scroller" class="flex-1 space-y-3 overflow-y-auto p-4">
                <div v-if="!messages.length && !pending" class="space-y-3">
                    <p class="text-sm text-muted-foreground">
                        Ask about this project. I can see your stages, tasks, deadlines, and notes.
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="s in suggestions"
                            :key="s"
                            @click="send(s)"
                            class="rounded-full border px-3 py-1.5 text-xs hover:bg-accent"
                        >
                            {{ s }}
                        </button>
                    </div>
                </div>

                <div
                    v-for="m in messages"
                    :key="m.id"
                    class="flex"
                    :class="m.role === 'user' ? 'justify-end' : 'justify-start'"
                >
                    <div
                        class="max-w-[85%] whitespace-pre-wrap rounded-2xl px-3.5 py-2 text-sm"
                        :class="m.role === 'user' ? 'bg-primary text-primary-foreground' : 'bg-muted'"
                    >
                        {{ m.content }}
                    </div>
                </div>

                <template v-if="pending">
                    <div class="flex justify-end">
                        <div class="max-w-[85%] whitespace-pre-wrap rounded-2xl bg-primary px-3.5 py-2 text-sm text-primary-foreground">
                            {{ pending }}
                        </div>
                    </div>
                    <div class="flex justify-start">
                        <div class="animate-pulse rounded-2xl bg-muted px-3.5 py-2 text-sm text-muted-foreground">
                            Thinking...
                        </div>
                    </div>
                </template>
            </div>

            <p v-if="error" class="border-t px-4 py-2 text-xs text-red-400">{{ error }}</p>

            <div class="flex items-end gap-2 border-t p-3">
                <textarea
                    v-model="input"
                    rows="2"
                    placeholder="Ask something... (Enter to send, Shift+Enter for a new line)"
                    class="flex-1 resize-none rounded-lg border bg-transparent px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                    @keydown.enter.exact.prevent="send()"
                />
                <button
                    @click="send()"
                    :disabled="!!pending || !input.trim()"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                >
                    <Send class="h-4 w-4" />
                </button>
            </div>
        </template>
    </div>
</template>