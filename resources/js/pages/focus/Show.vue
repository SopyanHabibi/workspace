<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import {
    ArrowLeft,
    CheckCircle2,
    FileText,
    Loader2,
    PanelLeft,
    PanelRight,
    Pause,
    Play,
    RotateCcw,
    X,
} from "lucide-vue-next";
import {
    computed,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
    watch,
} from "vue";
import DraftPane from "@/components/DraftPane.vue";
import FocusAssistant from "@/components/FocusAssistant.vue";
import FocusExplorer from "@/components/FocusExplorer.vue";
import FocusTaskOverview from "@/components/FocusTaskOverview.vue";
import { useFocusTimer } from "@/composables/useFocusTimer";

interface ExplorerTask {
    id: number;
    title: string;
    status: "todo" | "in_progress" | "done";
    blocked: boolean;
}

interface DraftItem {
    id: number;
    task_id: number;
    task_title: string | null;
    status: "queued" | "generating" | "ready" | "failed";
    content: string | null;
    error: string | null;
    format: "markdown" | "html";
}

interface ActivityItem {
    type: "created" | "completed" | "focus" | "draft";
    label: string;
    at: string;
}

const props = defineProps<{
    task: {
        id: number;
        title: string;
        description: string | null;
        status: string;
        importance: number;
        due_at: string | null;
        project_id: number;
        project: string;
        stage: string | null;
    };
    explorer: {
        project: string;
        stages: { id: number; name: string; tasks: ExplorerTask[] }[];
        unstaged: ExplorerTask[];
    };
    notes: { id: number; title: string; content: string | null }[];
    documents: { id: number; original_name: string; size_formatted: string }[];
    checklist: { id: number; title: string; is_done: boolean }[];
    focusMinutes: number;
    messages: any[];
    aiEnabled: boolean;
    drafts: DraftItem[];
    activity: ActivityItem[];
}>();

const opts = { preserveState: true, preserveScroll: true } as const;

// ---------- Timer ----------
const {
    mode,
    display,
    progress,
    running,
    sessions,
    toggle,
    reset,
    stop: stopTimer,
    flushThen,
} = useFocusTimer(props.task.id);

// ---------- Tata letak ----------
const showExplorer = ref(true);
const showAssistant = ref(true);
const mobilePanel = ref<"explorer" | "editor" | "assistant">("editor");

onMounted(() => {
    try {
        const saved = JSON.parse(localStorage.getItem("focus.layout") ?? "{}");

        if (typeof saved.explorer === "boolean")
            showExplorer.value = saved.explorer;

        if (typeof saved.assistant === "boolean")
            showAssistant.value = saved.assistant;
    } catch {
        // abaikan data tersimpan yang rusak
    }
});

watch([showExplorer, showAssistant], () => {
    try {
        localStorage.setItem(
            "focus.layout",
            JSON.stringify({
                explorer: showExplorer.value,
                assistant: showAssistant.value,
            }),
        );
    } catch {
        // penyimpanan penuh atau dinonaktifkan
    }
});

const explorerClass = computed(() => [
    mobilePanel.value === "explorer" ? "flex w-full" : "hidden",
    showExplorer.value ? "lg:flex lg:w-64" : "lg:hidden",
]);

const editorClass = computed(() => [
    mobilePanel.value === "editor" ? "flex" : "hidden",
    "lg:flex",
]);

const assistantClass = computed(() => [
    mobilePanel.value === "assistant" ? "flex w-full" : "hidden",
    showAssistant.value ? "lg:flex lg:w-96" : "lg:hidden",
]);

// ---------- Tab editor ----------
const openTabs = ref<number[]>([]);
const activeTab = ref<"task" | number>("task");
const contents = reactive<Record<number, string>>({});
const dirty = reactive<Record<number, boolean>>({});
const panes: Record<number, { save: () => Promise<boolean> } | null> = {};

function setPane(id: number, el: unknown) {
    panes[id] = (el as { save: () => Promise<boolean> } | null) ?? null;
}

const tabTitle = (id: number) =>
    `${props.drafts.find((d) => d.id === id)?.task_title ?? "Draft"}.md`;

function openDraft(id: number, given?: DraftItem) {
    const draft: DraftItem | undefined =
        given ?? props.drafts.find((d) => d.id === id);

    if (!draft || draft.status !== "ready") return;

    if (!(id in contents)) contents[id] = draft.content ?? "";

    if (!openTabs.value.includes(id)) openTabs.value.push(id);

    activeTab.value = id;
    mobilePanel.value = "editor";
}

function forgetTab(id: number) {
    openTabs.value = openTabs.value.filter((t) => t !== id);
    delete dirty[id];
    delete contents[id];

    if (activeTab.value === id)
        activeTab.value = openTabs.value.at(-1) ?? "task";
}

async function closeTab(id: number) {
    const saved = await panes[id]?.save();

    if (
        saved === false &&
        !confirm("This draft could not be saved. Close it anyway?")
    )
        return;

    openTabs.value = openTabs.value.filter((t) => t !== id);
    delete dirty[id];

    if (activeTab.value === id)
        activeTab.value = openTabs.value.at(-1) ?? "task";
}

function discard(id: number) {
    if (!confirm("Discard this draft? This cannot be undone.")) return;

    router.delete(`/drafts/${id}`, { ...opts, onSuccess: () => forgetTab(id) });
}

async function toNote(id: number) {
    const pane = panes[id];
    const saved = await pane?.save();

    if (saved === false) return;

    const markdown =
        (pane as unknown as { toMarkdown: () => string })?.toMarkdown?.() ?? "";

    router.post(`/drafts/${id}/note`, { content_override: markdown }, opts);
}

function retryDraft(id: number) {
    router.post(`/drafts/${id}/retry`, {}, opts);
}

function openFromAssistant(content: string) {
    router.post(
        `/focus/${props.task.id}/drafts`,
        { content },
        {
            ...opts,
            onSuccess: (page) => {
                const newest = (page.props.drafts as DraftItem[])[0];

                if (newest) openDraft(newest.id, newest);
            },
        },
    );
}

// ---------- Polling status draf ----------
const activeDrafts = computed(
    () =>
        props.drafts.filter(
            (d) => d.status === "queued" || d.status === "generating",
        ).length,
);
const readyDrafts = computed(
    () => props.drafts.filter((d) => d.status === "ready").length,
);

let poll: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    poll = setInterval(() => {
        if (activeDrafts.value > 0 && document.visibilityState === "visible") {
            router.reload({ only: ["drafts"] });
        }
    }, 5000);
});

onBeforeUnmount(() => {
    if (poll) clearInterval(poll);
});

// ---------- Navigasi aman ----------
async function saveAllDrafts() {
    await Promise.all(openTabs.value.map((id) => panes[id]?.save()));
}

async function leaveTo(url: string) {
    stopTimer();
    await saveAllDrafts();
    flushThen(() => router.visit(url));
}

const exit = () => leaveTo(`/projects/${props.task.project_id}`);
const goTask = (id: number) => leaveTo(`/focus/${id}`);

async function markDone() {
    stopTimer();
    await saveAllDrafts();
    flushThen(() => {
        router.patch(
            `/tasks/${props.task.id}`,
            { status: "done" },
            {
                onSuccess: () => router.visit("/dashboard"),
            },
        );
    });
}

function formatMinutes(min: number): string {
    return min < 60
        ? `${min} min`
        : `${Math.floor(min / 60)} h ${min % 60} min`;
}

const checklistDone = computed(
    () => props.checklist.filter((c) => c.is_done).length,
);

const tabClass = (active: boolean) =>
    active
        ? "border-b-2 border-[#D4A843] bg-[#0F1F42] font-medium text-[#E0B756]"
        : "border-b-2 border-transparent text-slate-600 hover:bg-[#FBF8F1] hover:text-[#0F1F42]";

const panelToggleClass = (active: boolean) =>
    active
        ? "bg-[#0F1F42] text-[#E0B756] shadow-sm"
        : "text-slate-500 hover:bg-[#FBF8F1] hover:text-[#0F1F42]";
</script>

<template>
    <Head :title="`Focus - ${task.title}`" />

    <div
        data-no-motion
        class="fixed inset-0 z-50 flex flex-col bg-[#FBF8F1] text-[#111D35]"
    >
        <!-- Bilah atas -->
        <header
            data-no-motion
            class="flex h-11 shrink-0 items-center gap-2 border-b border-slate-200/80 bg-white px-3 text-sm shadow-sm shadow-slate-900/5"
        >
            <button
                @click="exit"
                class="flex items-center gap-1.5 rounded-md px-2.5 py-1 text-slate-600 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
            >
                <ArrowLeft class="h-4 w-4 text-[#B88B28]" />
                <span class="hidden sm:inline">Project</span>
            </button>

            <div class="h-4 w-px bg-slate-200" />

            <nav
                class="flex min-w-0 items-center gap-1.5 text-xs text-slate-500"
            >
                <span class="hidden truncate sm:inline">{{
                    explorer.project
                }}</span>
                <span v-if="task.stage" class="hidden md:inline">/</span>
                <span v-if="task.stage" class="hidden truncate md:inline">{{
                    task.stage
                }}</span>
                <span class="hidden sm:inline">/</span>
                <span class="truncate font-semibold text-[#0F1F42]">{{
                    task.title
                }}</span>
            </nav>

            <div class="ml-auto flex items-center gap-1">
                <button
                    @click="showExplorer = !showExplorer"
                    class="hidden rounded-md p-1.5 transition-colors lg:inline-flex"
                    :class="panelToggleClass(showExplorer)"
                    title="Toggle explorer"
                >
                    <PanelLeft class="h-4 w-4" />
                </button>
                <button
                    @click="showAssistant = !showAssistant"
                    class="hidden rounded-md p-1.5 transition-colors lg:inline-flex"
                    :class="panelToggleClass(showAssistant)"
                    title="Toggle assistant"
                >
                    <PanelRight class="h-4 w-4" />
                </button>

                <button
                    @click="markDone"
                    class="ml-1 flex items-center gap-1.5 rounded-md border border-emerald-600/20 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 transition-colors hover:bg-emerald-100"
                >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    Mark done
                </button>
            </div>
        </header>

        <!-- Tiga panel -->
        <div class="flex min-h-0 flex-1">
            <aside
                :class="[
                    explorerClass,
                    'min-h-0 shrink-0 flex-col border-r border-slate-200/80 bg-[#FBF8F1]',
                ]"
            >
                <FocusExplorer
                    :explorer="explorer"
                    :current-task-id="task.id"
                    :drafts="drafts"
                    :active-draft-id="
                        typeof activeTab === 'number' ? activeTab : null
                    "
                    @navigate="goTask"
                    @open-draft="openDraft($event)"
                    @retry-draft="retryDraft"
                />
            </aside>

            <main
                :class="[
                    editorClass,
                    'min-h-0 min-w-0 flex-1 flex-col bg-white',
                ]"
            >
                <!-- Tab -->
                <div
                    class="flex h-9 shrink-0 items-end gap-1 overflow-x-auto border-b border-slate-200/80 bg-[#FBF8F1]/70 px-1.5 text-xs"
                >
                    <button
                        @click="activeTab = 'task'"
                        class="flex h-8 shrink-0 items-center gap-1.5 rounded-t-md px-3 transition-colors"
                        :class="tabClass(activeTab === 'task')"
                    >
                        <CheckCircle2
                            class="h-3.5 w-3.5"
                            :class="
                                activeTab === 'task'
                                    ? 'text-[#D4A843]'
                                    : 'text-[#B88B28]'
                            "
                        />
                        Task
                    </button>

                    <div
                        v-for="id in openTabs"
                        :key="id"
                        class="flex h-8 shrink-0 items-center rounded-t-md transition-colors"
                        :class="tabClass(activeTab === id)"
                    >
                        <button
                            @click="activeTab = id"
                            class="flex h-full items-center gap-1.5 pl-3 pr-1"
                        >
                            <FileText
                                class="h-3.5 w-3.5"
                                :class="
                                    activeTab === id
                                        ? 'text-[#D4A843]'
                                        : 'text-[#B88B28]'
                                "
                            />
                            <span class="max-w-40 truncate">{{
                                tabTitle(id)
                            }}</span>
                            <span
                                v-if="dirty[id]"
                                class="h-1.5 w-1.5 rounded-full bg-[#D4A843]"
                                title="Unsaved changes"
                            />
                        </button>
                        <button
                            @click="closeTab(id)"
                            class="rounded p-1 pr-2 transition-colors"
                            :class="
                                activeTab === id
                                    ? 'text-[#E0B756]/80 hover:text-white'
                                    : 'text-slate-400 hover:text-rose-600'
                            "
                            title="Close tab"
                        >
                            <X class="h-3 w-3" />
                        </button>
                    </div>
                </div>

                <!-- Isi tab -->
                <div class="min-h-0 flex-1">
                    <FocusTaskOverview
                        v-show="activeTab === 'task'"
                        :task="task"
                        :checklist="checklist"
                        :notes="notes"
                        :documents="documents"
                        :activity="activity"
                    />

                    <DraftPane
                        v-for="id in openTabs"
                        v-show="activeTab === id"
                        :key="id"
                        :ref="(el) => setPane(id, el)"
                        :draft-id="id"
                        :initial-content="
                            drafts.find((d) => d.id === id)?.content ?? ''
                        "
                        :initial-format="
                            drafts.find((d) => d.id === id)?.format ??
                            'markdown'
                        "
                        @saved="(value: string) => (contents[id] = value)"
                        @dirty="(value: boolean) => (dirty[id] = value)"
                        @note="toNote(id)"
                        @discard="discard(id)"
                    />
                </div>
            </main>

            <aside
                :class="[
                    assistantClass,
                    'min-h-0 shrink-0 flex-col border-l border-slate-200/80 bg-[#FBF8F1]',
                ]"
            >
                <FocusAssistant
                    :project-id="task.project_id"
                    :task-id="task.id"
                    :messages="messages"
                    :enabled="aiEnabled"
                    @approved="showExplorer = true"
                    @open-editor="openFromAssistant"
                />
            </aside>
        </div>

        <!-- Navigasi panel di layar kecil -->
        <nav
            class="flex shrink-0 gap-1 border-t border-slate-200/80 bg-white p-1 text-xs lg:hidden"
        >
            <button
                v-for="p in ['explorer', 'editor', 'assistant'] as const"
                :key="p"
                @click="mobilePanel = p"
                class="flex-1 rounded-md py-1.5 capitalize transition-colors"
                :class="
                    mobilePanel === p
                        ? 'bg-[#0F1F42] font-semibold text-[#E0B756]'
                        : 'text-slate-600 hover:bg-[#FBF8F1] hover:text-[#0F1F42]'
                "
            >
                {{ p }}
            </button>
        </nav>

        <!-- Bilah status -->
        <footer
            class="relative flex h-8 shrink-0 items-center gap-4 border-t border-slate-200/80 bg-white px-3 text-xs text-slate-600"
        >
            <div
                class="absolute left-0 top-0 h-[2px] bg-[#D4A843] transition-all duration-300"
                :style="{ width: progress + '%' }"
            />

            <span class="hidden sm:inline"
                >Checklist {{ checklistDone }}/{{ checklist.length }}</span
            >
            <span class="hidden md:inline"
                >On this task: {{ formatMinutes(focusMinutes) }}</span
            >

            <span
                v-if="activeDrafts > 0"
                class="flex items-center gap-1 rounded-full bg-[#D4A843]/15 px-2 py-0.5 font-medium text-[#9C731B]"
            >
                <Loader2 class="h-3 w-3 animate-spin text-[#B88B28]" />
                AI writing {{ activeDrafts }}
                {{ activeDrafts === 1 ? "draft" : "drafts" }}
            </span>
            <span v-else-if="readyDrafts > 0" class="hidden sm:inline"
                >{{ readyDrafts }} AI
                {{ readyDrafts === 1 ? "draft" : "drafts" }}</span
            >

            <div class="ml-auto flex items-center gap-2">
                <span class="hidden sm:inline"
                    >{{ sessions }}
                    {{ sessions === 1 ? "session" : "sessions" }}</span
                >
                <span
                    class="font-semibold"
                    :class="
                        mode === 'focus' ? 'text-[#0F1F42]' : 'text-emerald-700'
                    "
                >
                    {{ mode === "focus" ? "Focus" : "Break" }}
                </span>
                <span class="font-mono tabular-nums text-[#0F1F42]">{{
                    display
                }}</span>

                <button
                    @click="toggle"
                    class="rounded-md p-1 text-slate-600 transition-colors hover:bg-[#0F1F42] hover:text-[#E0B756]"
                    :title="running ? 'Pause' : 'Start'"
                >
                    <Pause v-if="running" class="h-3.5 w-3.5" />
                    <Play v-else class="h-3.5 w-3.5" />
                </button>
                <button
                    @click="reset"
                    class="rounded-md p-1 text-slate-600 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
                    title="Reset"
                >
                    <RotateCcw class="h-3.5 w-3.5" />
                </button>
            </div>
        </footer>
    </div>
</template>