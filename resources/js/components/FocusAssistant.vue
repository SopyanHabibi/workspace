<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import {
    CheckCircle2,
    MinusCircle,
    Send,
    Sparkles,
    Trash2,
} from "lucide-vue-next";
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import MarkdownView from "@/components/MarkdownView.vue";

interface ProposalTask {
    task_id: number;
    title: string;
    action: "draft" | "skip";
    reason: string;
}

interface Proposal {
    id: number;
    summary: string | null;
    status: "pending" | "approved" | "dismissed";
    tasks: ProposalTask[];
}

interface ChatMessage {
    id: number;
    role: "user" | "assistant";
    content: string;
    proposal: Proposal | null;
}

const props = defineProps<{
    projectId: number;
    taskId: number;
    messages: ChatMessage[];
    enabled: boolean;
}>();

const emit = defineEmits<{ approved: []; "open-editor": [content: string] }>();

const input = ref("");
const pending = ref<string | null>(null); // pesan pengguna yang sedang dikirim
const streamText = ref(""); // teks balasan yang sedang "diketik"
const busyProposal = ref<number | null>(null);
const error = ref("");
const scroller = ref<HTMLElement | null>(null);

const suggestions = [
    "Apa yang perlu kuselesaikan di task ini?",
    "Tolong kerjakan stage berikutnya sementara aku mengerjakan task ini",
    "Setelah ini sebaiknya kukerjakan apa?",
];

const opts = { preserveState: true, preserveScroll: true } as const;

// ---------- Scroll ----------
let stickToBottom = true;

function onScroll() {
    const el = scroller.value;

    if (el) {
        stickToBottom = el.scrollHeight - el.scrollTop - el.clientHeight < 80;
    }
}

async function scrollDown(force = false) {
    await nextTick();

    if (force || stickToBottom) {
        scroller.value?.scrollTo({ top: scroller.value.scrollHeight });
    }
}

function copyMessage(text: string) {
    navigator.clipboard.writeText(text);
}

// ---------- Efek mengetik ----------
let target = "";
let shown = 0;
let drainTimer: ReturnType<typeof setInterval> | null = null;

function startDrain() {
    stopDrain();

    drainTimer = setInterval(() => {
        if (shown >= target.length) return;

        const backlog = target.length - shown;
        shown = Math.min(
            target.length,
            shown + Math.max(3, Math.ceil(backlog / 10)),
        );

        const last = target.charCodeAt(shown - 1);

        if (last >= 0xd800 && last <= 0xdbff) shown++;

        streamText.value = target.slice(0, shown);
        scrollDown();
    }, 50);
}

function stopDrain() {
    if (drainTimer) clearInterval(drainTimer);
    drainTimer = null;
}

function waitDrained(): Promise<void> {
    return new Promise((resolve) => {
        const check = () =>
            shown >= target.length ? resolve() : setTimeout(check, 50);
        check();
    });
}

// ---------- Streaming dari server ----------
let controller: AbortController | null = null;

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : "";
}

async function errorFromResponse(res: Response): Promise<string> {
    if (res.status === 419)
        return "Your session expired. Refresh the page and try again.";
    if (res.status === 429)
        return "Too many messages. Wait a moment and try again.";

    try {
        const json = await res.json();

        return (
            json.errors?.message?.[0] ??
            json.message ??
            "Failed to get a reply."
        );
    } catch {
        return "Failed to get a reply.";
    }
}

function parseEvent(raw: string): { name: string; data: any } | null {
    let name = "message";
    let data = "";

    for (const line of raw.split("\n")) {
        if (line.startsWith("event:")) name = line.slice(6).trim();
        else if (line.startsWith("data:")) data += line.slice(5).trim();
    }

    if (!data) return null;

    try {
        return { name, data: JSON.parse(data) };
    } catch {
        return null;
    }
}

async function readStream(body: ReadableStream<Uint8Array>) {
    const reader = body.getReader();
    const decoder = new TextDecoder();
    let buffer = "";
    let finished = false;

    while (true) {
        const { value, done } = await reader.read();

        if (done) break;

        buffer += decoder.decode(value, { stream: true });

        let idx: number;

        while ((idx = buffer.indexOf("\n\n")) !== -1) {
            const event = parseEvent(buffer.slice(0, idx));
            buffer = buffer.slice(idx + 2);

            if (!event) continue;

            if (event.name === "delta") {
                target += event.data.text;
            } else if (event.name === "error") {
                throw new Error(event.data.message);
            } else if (event.name === "done") {
                target = event.data.reply;
                finished = true;
            }
        }
    }

    if (!finished) {
        throw new Error(
            "The connection was interrupted before the reply was complete.",
        );
    }
}

async function send(text?: string) {
    const message = (text ?? input.value).trim();

    if (!message || pending.value) return;

    pending.value = message;
    error.value = "";
    input.value = "";
    target = "";
    shown = 0;
    streamText.value = "";
    stickToBottom = true;
    scrollDown(true);
    startDrain();

    controller = new AbortController();

    try {
        const res = await fetch(
            `/projects/${props.projectId}/assistant/stream`,
            {
                method: "POST",
                signal: controller.signal,
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    "X-XSRF-TOKEN": xsrfToken(),
                },
                body: JSON.stringify({ message, task_id: props.taskId }),
            },
        );

        if (!res.ok || !res.body) {
            throw new Error(await errorFromResponse(res));
        }

        await readStream(res.body);
        await waitDrained();

        await new Promise<void>((resolve) =>
            router.reload({
                only: ["messages"],
                onFinish: () => resolve(),
            }),
        );
    } catch (e) {
        if ((e as Error).name !== "AbortError") {
            error.value = (e as Error).message || "Failed to get a reply.";
            input.value = message;
        }
    } finally {
        stopDrain();
        pending.value = null;
        streamText.value = "";
        controller = null;
        scrollDown();
    }
}

onBeforeUnmount(() => {
    controller?.abort();
    stopDrain();
});

// ---------- Aksi lain ----------
function approve(p: Proposal) {
    if (busyProposal.value) return;

    busyProposal.value = p.id;
    error.value = "";

    router.post(
        `/proposals/${p.id}/approve`,
        {},
        {
            ...opts,
            onSuccess: () => emit("approved"),
            onError: (errors: Record<string, string>) => {
                error.value = errors.proposal ?? "Failed to start the drafts.";
            },
            onFinish: () => {
                busyProposal.value = null;
            },
        },
    );
}

function dismiss(p: Proposal) {
    router.post(`/proposals/${p.id}/dismiss`, {}, opts);
}

function clearChat() {
    if (confirm("Clear this conversation?")) {
        router.delete(`/projects/${props.projectId}/assistant`, opts);
    }
}

watch(
    () => props.messages.length,
    () => scrollDown(),
);
onMounted(() => scrollDown(true));
</script>

<template>
    <div class="flex h-full min-h-0 flex-col bg-white text-[#111D35]">
        <div class="flex items-center justify-between border-b border-slate-200/80 bg-[#FBF8F1]/80 px-4 py-3">
            <div class="flex items-center gap-2">
                <Sparkles class="h-4 w-4 text-[#B88B28]" />
                <h2 class="font-serif text-sm font-semibold text-[#0F1F42]">Project assistant</h2>
            </div>
            <button
                v-if="messages.length && !pending"
                @click="clearChat"
                class="rounded-md p-1 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600"
                title="Clear conversation"
            >
                <Trash2 class="h-4 w-4" />
            </button>
        </div>

        <div
            v-if="!enabled"
            class="flex flex-1 items-center justify-center p-6 text-center text-sm text-slate-500"
        >
            The AI assistant is not active. Add an API key in the .env file to
            enable it.
        </div>

        <template v-else>
            <div
                ref="scroller"
                @scroll.passive="onScroll"
                class="flex-1 space-y-3 overflow-y-auto bg-[#FBF8F1]/35 p-4"
            >
                <div v-if="!messages.length && !pending" class="space-y-3">
                    <p class="text-sm leading-relaxed text-slate-600">
                        Ask about this project, or ask me to draft other tasks
                        while you work on this one. I always propose first and
                        only start after you approve.
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="s in suggestions"
                            :key="s"
                            @click="send(s)"
                            class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-left text-xs font-medium text-[#0F1F42] transition-colors hover:border-[#D4A843]/60 hover:bg-[#FBF8F1]"
                        >
                            {{ s }}
                        </button>
                    </div>
                </div>

                <div v-for="m in messages" :key="m.id" class="space-y-2">
                    <div v-if="m.role === 'user'" class="flex justify-end">
                        <div
                            class="max-w-[85%] whitespace-pre-wrap rounded-2xl bg-[#0F1F42] px-3.5 py-2 text-sm text-[#FBF8F1] shadow-sm"
                        >
                            {{ m.content }}
                        </div>
                    </div>

                    <div
                        v-else
                        class="rounded-2xl border border-slate-200/80 bg-white px-4 py-3 text-[#111D35] shadow-sm shadow-slate-900/5"
                    >
                        <MarkdownView :text="m.content" />
                        <div
                            class="mt-2 flex items-center gap-1 border-t border-slate-100 pt-2 text-xs"
                        >
                            <button
                                @click="copyMessage(m.content)"
                                class="rounded px-2 py-1 text-slate-500 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
                            >
                                Copy
                            </button>
                            <button
                                @click="emit('open-editor', m.content)"
                                class="rounded px-2 py-1 text-slate-500 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
                            >
                                Open in editor
                            </button>
                        </div>
                    </div>

                    <!-- Kartu usulan pekerjaan -->
                    <div
                        v-if="m.proposal"
                        class="ml-1 space-y-3 rounded-xl border border-[#D4A843]/40 bg-[#FBF8F1] p-3.5 shadow-sm"
                    >
                        <div class="space-y-0.5">
                            <p
                                class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#B88B28]"
                            >
                                Proposed work
                            </p>
                            <p
                                v-if="m.proposal.summary"
                                class="text-xs leading-relaxed text-slate-600"
                            >
                                {{ m.proposal.summary }}
                            </p>
                        </div>

                        <ul class="space-y-1.5">
                            <li
                                v-for="t in m.proposal.tasks"
                                :key="t.task_id"
                                class="flex items-start gap-2 text-sm"
                            >
                                <CheckCircle2
                                    v-if="t.action === 'draft'"
                                    class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600"
                                />
                                <MinusCircle
                                    v-else
                                    class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"
                                />
                                <div class="min-w-0">
                                    <p
                                        class="font-medium text-[#0F1F42]"
                                        :class="{
                                            'text-slate-400 line-through':
                                                t.action === 'skip',
                                        }"
                                    >
                                        {{ t.title }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{
                                            t.action === "draft"
                                                ? "Will draft"
                                                : "Skipped"
                                        }}<span v-if="t.reason">
                                            · {{ t.reason }}</span
                                        >
                                    </p>
                                </div>
                            </li>
                        </ul>

                        <div
                            v-if="m.proposal.status === 'pending'"
                            class="flex gap-2"
                        >
                            <button
                                @click="approve(m.proposal)"
                                :disabled="busyProposal === m.proposal.id"
                                class="rounded-lg bg-[#D4A843] px-3 py-1.5 text-xs font-semibold text-[#0F1F42] transition-colors hover:bg-[#E0B756] disabled:opacity-50"
                            >
                                {{
                                    busyProposal === m.proposal.id
                                        ? "Starting..."
                                        : "Approve and start"
                                }}
                            </button>
                            <button
                                @click="dismiss(m.proposal)"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-50 hover:text-[#0F1F42]"
                            >
                                Dismiss
                            </button>
                        </div>
                        <p
                            v-else-if="m.proposal.status === 'approved'"
                            class="text-xs font-medium text-emerald-700"
                        >
                            Approved. Drafts are being written, see the Drafts
                            tab.
                        </p>
                        <p v-else class="text-xs text-slate-500">
                            Dismissed.
                        </p>
                    </div>
                </div>

                <!-- Pesan yang sedang berlangsung -->
                <template v-if="pending">
                    <div class="flex justify-end">
                        <div
                            class="max-w-[85%] whitespace-pre-wrap rounded-2xl bg-[#0F1F42] px-3.5 py-2 text-sm text-[#FBF8F1] shadow-sm"
                        >
                            {{ pending }}
                        </div>
                    </div>

                    <div
                        class="rounded-2xl border border-slate-200/80 bg-white px-4 py-3 text-[#111D35] shadow-sm"
                    >
                        <MarkdownView
                            v-if="streamText"
                            :text="streamText"
                            streaming
                        />
                        <p
                            v-else
                            class="animate-pulse text-sm text-slate-500"
                        >
                            Thinking...
                        </p>
                    </div>
                </template>
            </div>

            <p v-if="error" class="border-t border-rose-200 bg-rose-50 px-4 py-2 text-xs text-rose-700">
                {{ error }}
            </p>

            <div class="flex items-end gap-2 border-t border-slate-200/80 bg-white p-3">
                <textarea
                    v-model="input"
                    rows="2"
                    placeholder="Ask something... (Enter to send, Shift+Enter for a new line)"
                    class="flex-1 resize-none rounded-lg border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                    @keydown.enter.exact.prevent="send()"
                />
                <button
                    @click="send()"
                    :disabled="!!pending || !input.trim()"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#0F1F42] text-[#E0B756] transition-colors hover:bg-[#162B5A] active:scale-95 disabled:opacity-50"
                >
                    <Send class="h-4 w-4" />
                </button>
            </div>
        </template>
    </div>
</template>