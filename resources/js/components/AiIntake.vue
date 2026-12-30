<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, FileText, Loader2, Paperclip, Sparkles, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import MarkdownView from '@/components/MarkdownView.vue';

interface IntakeMessage {
    role: 'user' | 'assistant';
    content: string;
    kind?: string;
}

interface PlanTask {
    key: string;
    title: string;
    importance: number;
    due_date: string | null;
    depends_on: string[];
}

interface Intake {
    id: number;
    status: 'draft' | 'planned';
    title: string;
    deadline: string | null;
    messages: IntakeMessage[];
    attachments: { id: number; name: string; size: number }[];
    plan: {
        project: { name: string; description: string | null };
        stages: { name: string; tasks: PlanTask[] }[];
    } | null;
}

const props = defineProps<{ intake: Intake | null }>();

const MAX_FILES = 5;
const MAX_FILE_BYTES = 10 * 1024 * 1024;

const startForm = useForm({ message: '', files: [] as File[] });
const replyForm = useForm({ message: '', files: [] as File[] });

const busy = ref(false);
const actionError = ref('');
const fileError = ref('');
const startFileInput = ref<HTMLInputElement | null>(null);
const replyFileInput = ref<HTMLInputElement | null>(null);

const working = computed(() => startForm.processing || replyForm.processing || busy.value);

const serverFileError = computed(() => {
    const all = { ...startForm.errors, ...replyForm.errors } as Record<string, string>;

    return Object.entries(all).find(([key]) => key.startsWith('files'))?.[1] ?? '';
});

const error = computed(
    () =>
        actionError.value ||
        fileError.value ||
        startForm.errors.message ||
        replyForm.errors.message ||
        serverFileError.value,
);

// Permintaan baru berhasil dibuat di server: bersihkan isian awal
watch(
    () => props.intake?.id,
    (id) => {
        if (id) startForm.reset();
    },
);

const last = computed(() => props.intake?.messages.at(-1) ?? null);
const needsReply = computed(() => props.intake?.status === 'draft' && last.value?.role === 'assistant');
const stalled = computed(() => props.intake?.status === 'draft' && last.value?.role === 'user');
const taskCount = computed(() => props.intake?.plan?.stages.reduce((sum, s) => sum + s.tasks.length, 0) ?? 0);

function pickFiles(event: Event, form: typeof startForm) {
    fileError.value = '';

    const input = event.target as HTMLInputElement;
    const existing = props.intake?.attachments.length ?? 0;

    for (const file of Array.from(input.files ?? [])) {
        if (file.size > MAX_FILE_BYTES) {
            fileError.value = `"${file.name}" is larger than 10 MB.`;
            continue;
        }

        if (form.files.length + existing >= MAX_FILES) {
            fileError.value = 'You can attach up to 5 files.';
            break;
        }

        form.files = [...form.files, file];
    }

    input.value = '';
}

function removeFile(form: typeof startForm, index: number) {
    form.files = form.files.filter((_, i) => i !== index);
}

function start() {
    if (!startForm.message.trim() || working.value) return;

    actionError.value = '';
    fileError.value = '';

    startForm.post('/intake', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => startForm.reset(),
    });
}

function sendReply() {
    if (working.value || !props.intake) return;

    actionError.value = '';
    fileError.value = '';

    replyForm.post(`/intake/${props.intake.id}/reply`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => replyForm.reset(),
    });
}

function post(url: string) {
    if (working.value) return;

    actionError.value = '';
    busy.value = true;

    router.post(url, {}, {
        preserveScroll: true,
        onError: (errors) => {
            actionError.value = errors.message ?? errors.plan ?? 'Something went wrong. Try again.';
        },
        onFinish: () => {
            busy.value = false;
        },
    });
}

const skip = () => post(`/intake/${props.intake!.id}/reply`);
const retry = () => post(`/intake/${props.intake!.id}/retry`);
const create = () => post(`/inbox/${props.intake!.id}/generate`);

function cancel() {
    if (!props.intake || !confirm('Discard this request and its attached files?')) return;

    router.delete(`/intake/${props.intake.id}`, { preserveScroll: true });
}

function formatDate(value: string | null): string {
    if (!value) return 'No deadline';

    return new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}

function formatSize(bytes: number): string {
    return bytes < 1048576 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1048576).toFixed(1)} MB`;
}
</script>

<template>
    <section class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div class="flex items-center gap-2.5">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28]">
                <Sparkles class="h-4 w-4" />
            </div>
            <div>
                <h2 class="font-serif text-lg font-semibold leading-tight text-[#0F1F42]">WorkSpace AI</h2>
                <p class="text-xs text-slate-500">Describe your work and let AI help you get started.</p>
            </div>
        </div>

        <!-- 1. Belum ada permintaan aktif -->
        <template v-if="!intake">
            <textarea
                v-model="startForm.message"
                rows="3"
                placeholder="Tell me what you need to do... (e.g. I have a report assignment, deadline in 2 weeks)"
                class="w-full resize-none rounded-lg border border-slate-200/90 bg-[#FBF8F1]/60 px-3.5 py-2.5 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                @keydown.enter.exact.prevent="start"
            />

            <div v-if="startForm.files.length" class="flex flex-wrap gap-1.5">
                <span
                    v-for="(f, i) in startForm.files"
                    :key="i"
                    class="flex items-center gap-1.5 rounded-full border border-slate-200 bg-[#FBF8F1] px-2.5 py-1 text-xs text-[#0F1F42]"
                >
                    <FileText class="h-3 w-3 text-[#B88B28]" />
                    <span class="max-w-40 truncate">{{ f.name }}</span>
                    <button @click="removeFile(startForm, i)" class="text-slate-400 hover:text-red-600">
                        <X class="h-3 w-3" />
                    </button>
                </span>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <input
                        ref="startFileInput"
                        type="file"
                        multiple
                        class="hidden"
                        accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.csv,.txt,.md,.png,.jpg,.jpeg,.webp"
                        @change="pickFiles($event, startForm)"
                    />
                    <button
                        @click="startFileInput?.click()"
                        class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-[#0F1F42] transition-colors hover:border-[#D4A843]/60 hover:bg-[#FBF8F1]"
                    >
                        <Paperclip class="h-3.5 w-3.5 text-[#B88B28]" />
                        Attach files
                    </button>
                </div>

                <button
                    @click="start"
                    :disabled="!startForm.message.trim() || working"
                    class="flex items-center gap-1.5 rounded-lg bg-[#D4A843] px-4 py-2 text-xs font-semibold text-[#0F1F42] shadow-sm transition-all hover:bg-[#E0B756] disabled:opacity-50"
                >
                    <Loader2 v-if="startForm.processing" class="h-3.5 w-3.5 animate-spin" />
                    <Sparkles v-else class="h-3.5 w-3.5" />
                    {{ startForm.processing ? 'Thinking...' : 'Generate plan' }}
                </button>
            </div>

            <p class="text-[11px] text-slate-500">
                Attached files go into the new project's Documents. For now the assistant only sees file names, not their contents.
                Your text is sent to the AI provider.
            </p>
        </template>

        <!-- 2. Percakapan klarifikasi -->
        <template v-else-if="intake.status === 'draft'">
            <div class="space-y-3">
                <template v-for="(m, i) in intake.messages" :key="i">
                    <div v-if="m.role === 'user'" class="flex justify-end">
                        <div class="max-w-[85%] whitespace-pre-wrap rounded-2xl bg-[#0F1F42] px-3.5 py-2 text-sm text-[#FBF8F1]">
                            {{ m.content }}
                        </div>
                    </div>
                    <div v-else class="rounded-2xl border border-slate-200/80 bg-[#FBF8F1] px-4 py-3 text-[#111D35]">
                        <MarkdownView :text="m.content" />
                    </div>
                </template>
            </div>

            <div v-if="intake.attachments.length" class="flex flex-wrap gap-1.5">
                <span
                    v-for="a in intake.attachments"
                    :key="a.id"
                    class="flex items-center gap-1.5 rounded-full border border-slate-200 bg-[#FBF8F1] px-2.5 py-1 text-xs text-slate-600"
                >
                    <FileText class="h-3 w-3 text-[#B88B28]" />
                    <span class="max-w-40 truncate">{{ a.name }}</span>
                    <span>{{ formatSize(a.size) }}</span>
                </span>
            </div>

            <!-- Menunggu jawaban pengguna -->
            <template v-if="needsReply">
                <textarea
                    v-model="replyForm.message"
                    rows="2"
                    placeholder="Your answer..."
                    class="w-full resize-none rounded-lg border border-slate-200/90 bg-[#FBF8F1]/60 px-3.5 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                    @keydown.enter.exact.prevent="sendReply"
                />

                <div v-if="replyForm.files.length" class="flex flex-wrap gap-1.5">
                    <span
                        v-for="(f, i) in replyForm.files"
                        :key="i"
                        class="flex items-center gap-1.5 rounded-full border border-slate-200 bg-[#FBF8F1] px-2.5 py-1 text-xs text-[#0F1F42]"
                    >
                        <FileText class="h-3 w-3 text-[#B88B28]" />
                        <span class="max-w-40 truncate">{{ f.name }}</span>
                        <button @click="removeFile(replyForm, i)" class="text-slate-400 hover:text-red-600">
                            <X class="h-3 w-3" />
                        </button>
                    </span>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <input
                            ref="replyFileInput"
                            type="file"
                            multiple
                            class="hidden"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.csv,.txt,.md,.png,.jpg,.jpeg,.webp"
                            @change="pickFiles($event, replyForm)"
                        />
                        <button
                            @click="replyFileInput?.click()"
                            class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-[#0F1F42] transition-colors hover:border-[#D4A843]/60 hover:bg-[#FBF8F1]"
                        >
                            <Paperclip class="h-3.5 w-3.5 text-[#B88B28]" />
                            Attach files
                        </button>
                        <button @click="cancel" :disabled="working" class="text-xs text-slate-500 hover:text-red-600">
                            Cancel
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            @click="skip"
                            :disabled="working"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-[#0F1F42] hover:bg-[#FBF8F1] disabled:opacity-50"
                        >
                            Skip
                        </button>
                        <button
                            @click="sendReply"
                            :disabled="working || (!replyForm.message.trim() && !replyForm.files.length)"
                            class="flex items-center gap-1.5 rounded-lg bg-[#D4A843] px-4 py-1.5 text-xs font-semibold text-[#0F1F42] hover:bg-[#E0B756] disabled:opacity-50"
                        >
                            <Loader2 v-if="working" class="h-3.5 w-3.5 animate-spin" />
                            Send
                        </button>
                    </div>
                </div>
            </template>

            <!-- Giliran gagal: asisten belum membalas -->
            <div v-else-if="stalled" class="flex items-center justify-between gap-2 rounded-lg border border-dashed border-slate-300 bg-[#FBF8F1]/60 p-3">
                <p class="text-xs text-slate-500">The assistant has not replied yet.</p>
                <div class="flex items-center gap-2">
                    <button @click="cancel" :disabled="working" class="text-xs text-slate-500 hover:text-red-600">
                        Cancel
                    </button>
                    <button
                        @click="retry"
                        :disabled="working"
                        class="flex items-center gap-1.5 rounded-lg bg-[#D4A843] px-3 py-1.5 text-xs font-semibold text-[#0F1F42] hover:bg-[#E0B756] disabled:opacity-50"
                    >
                        <Loader2 v-if="busy" class="h-3.5 w-3.5 animate-spin" />
                        Try again
                    </button>
                </div>
            </div>
        </template>

        <!-- 3. Kartu rencana: tinjau lalu buat -->
        <template v-else-if="intake.plan">
            <div class="space-y-3 rounded-xl border border-[#D4A843]/40 bg-[#FBF8F1] p-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#B88B28]">Plan ready</p>
                    <h3 class="mt-0.5 font-serif text-base font-semibold text-[#0F1F42]">{{ intake.plan.project.name }}</h3>
                    <p v-if="intake.plan.project.description" class="mt-1 text-xs text-slate-600">
                        {{ intake.plan.project.description }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5">
                        <CalendarDays class="h-3.5 w-3.5 text-[#B88B28]" />
                        Deadline: <strong class="text-[#0F1F42]">{{ formatDate(intake.deadline) }}</strong>
                    </span>
                    <span>{{ intake.plan.stages.length }} stages · {{ taskCount }} tasks</span>
                </div>

                <div v-if="intake.attachments.length" class="space-y-1">
                    <p class="text-xs text-slate-500">Will be attached to the project:</p>
                    <div class="flex flex-wrap gap-1.5">
                        <span
                            v-for="a in intake.attachments"
                            :key="a.id"
                            class="flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs text-[#0F1F42]"
                        >
                            <FileText class="h-3 w-3 text-[#B88B28]" />
                            <span class="max-w-40 truncate">{{ a.name }}</span>
                        </span>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <details v-for="(s, i) in intake.plan.stages" :key="i" class="rounded-lg border border-slate-200/80 bg-white px-3 py-2 text-sm">
                        <summary class="flex cursor-pointer items-center justify-between gap-2">
                            <span class="font-medium text-[#0F1F42]">{{ s.name }}</span>
                            <span class="text-xs text-slate-500">{{ s.tasks.length }} tasks</span>
                        </summary>
                        <ul class="mt-2 space-y-1">
                            <li v-for="t in s.tasks" :key="t.key" class="flex items-start justify-between gap-3 text-xs text-slate-700">
                                <span>{{ t.title }}</span>
                                <span v-if="t.due_date" class="shrink-0 text-slate-400">{{ formatDate(t.due_date) }}</span>
                            </li>
                        </ul>
                    </details>
                </div>

                <p class="text-[11px] text-slate-500">
                    Creating this also adds the project deadline and a milestone for each stage to your Calendar.
                </p>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-3 text-xs">
                        <Link :href="`/inbox/${intake.id}`" class="text-slate-600 hover:text-[#0F1F42]">Edit plan</Link>
                        <button @click="cancel" :disabled="working" class="text-slate-500 hover:text-red-600">Cancel</button>
                    </div>

                    <button
                        @click="create"
                        :disabled="working"
                        class="flex items-center gap-1.5 rounded-lg bg-[#D4A843] px-4 py-2 text-xs font-semibold text-[#0F1F42] hover:bg-[#E0B756] disabled:opacity-50"
                    >
                        <Loader2 v-if="busy" class="h-3.5 w-3.5 animate-spin" />
                        {{ busy ? 'Creating...' : 'Create everything' }}
                    </button>
                </div>
            </div>
        </template>

        <p v-if="error" class="text-xs text-red-600">{{ error }}</p>
    </section>
</template>