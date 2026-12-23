<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
    FolderKanban,
    NotebookPen,
    Pencil,
    Pin,
    PinOff,
    Plus,
    Search,
    Trash2,
    X,
} from "lucide-vue-next";
import {
    computed,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
    type Directive,
} from "vue";
import { toast } from "vue-sonner";
import Dropdown, { type SelectOption } from "@/components/Dropdown.vue";

interface NoteItem {
    id: number;
    title: string;
    content: string | null;
    type: "personal" | "project" | "task";
    is_pinned: boolean;
    project_name: string;
    task_title: string | null;
    updated_at: string;
}

interface ProjectOption {
    id: number;
    name: string;
    tasks: { id: number; title: string }[];
}

const props = defineProps<{
    notes: NoteItem[];
    typeFilter: string | null;
    projects: ProjectOption[];
}>();

const search = ref("");
const showForm = ref(false);
const isNavigating = ref(false);
const noteToDelete = ref<NoteItem | null>(null);
const deletingNoteId = ref<number | null>(null);

const form = useForm({
    title: "",
    content: "",
    type: "personal" as "personal" | "project" | "task",
    project_id: null as number | null,
    task_id: null as number | null,
});

const typeOptions: SelectOption[] = [
    { label: "Personal", value: "personal" },
    { label: "Project Note", value: "project" },
    { label: "Task Note", value: "task" },
];

const projectOptions = computed<SelectOption[]>(() => [
    { label: "Select project...", value: null },
    ...props.projects.map((p) => ({ label: p.name, value: p.id })),
]);

const availableTasks = computed(
    () => props.projects.find((p) => p.id === form.project_id)?.tasks ?? [],
);

const taskOptions = computed<SelectOption[]>(() => [
    { label: "Select task...", value: null },
    ...availableTasks.value.map((t) => ({ label: t.title, value: t.id })),
]);

watch(
    () => form.type,
    (newType) => {
        if (newType === "personal") {
            form.project_id = null;
            form.task_id = null;
        } else if (newType === "project") {
            form.task_id = null;
        }
    },
);

watch(
    () => form.project_id,
    () => {
        form.task_id = null;
    },
);

const tabs = [
    { label: "All Notes", value: null },
    { label: "Personal", value: "personal" },
    { label: "Project Notes", value: "project" },
    { label: "Task Notes", value: "task" },
];

const typeStyle: Record<string, string> = {
    personal: "border border-purple-200 bg-purple-50 text-purple-700",
    project: "border border-[#D4A843]/40 bg-[#D4A843]/15 text-[#9C731B]",
    task: "border border-orange-200 bg-orange-50 text-orange-700",
};

const typeLabel: Record<string, string> = {
    personal: "Personal",
    project: "Project",
    task: "Task",
};

const filtered = computed(() =>
    props.notes.filter(
        (n) =>
            n.title.toLowerCase().includes(search.value.toLowerCase()) ||
            (n.content ?? "")
                .toLowerCase()
                .includes(search.value.toLowerCase()),
    ),
);

function switchTab(value: string | null) {
    router.get("/notes", value ? { type: value } : {}, { preserveState: true });
}

function formatUpdated(value: string): string {
    const d = new Date(value);
    const now = new Date();
    const diffMs = now.getTime() - d.getTime();
    const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
    const diffDays = Math.floor(diffHours / 24);

    if (diffHours < 1) return "Just now";
    if (diffHours < 24)
        return `Updated ${diffHours} hour${diffHours > 1 ? "s" : ""} ago`;
    if (diffDays === 1) return "Updated yesterday";
    return `Updated ${d.toLocaleDateString("id-ID", { day: "numeric", month: "short" })}`;
}

function submit() {
    form.post("/notes", {
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
}

function togglePin(note: NoteItem) {
    const wasPinned = note.is_pinned;

    router.patch(
        `/notes/${note.id}/pin`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(wasPinned ? "Note unpinned." : "Note pinned.");
            },
        },
    );
}

function deleteNote(note: NoteItem) {
    noteToDelete.value = note;
}

function cancelDelete() {
    if (deletingNoteId.value !== null) return;

    noteToDelete.value = null;
}

function confirmDelete() {
    const note = noteToDelete.value;

    if (!note || deletingNoteId.value !== null) return;

    deletingNoteId.value = note.id;

    router.delete(`/notes/${note.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success("Note deleted successfully.");
            noteToDelete.value = null;
        },
        onFinish: () => {
            deletingNoteId.value = null;
        },
    });
}

let savedScrollY = 0;
let savedHtmlOverflow = "";
let savedBodyStyle = "";

function lockBackgroundScroll(locked: boolean) {
    if (typeof document === "undefined") return;

    const html = document.documentElement;
    const body = document.body;

    if (locked) {
        if (body.dataset.modalScrollLocked === "true") return;
        savedScrollY = window.scrollY;
        savedHtmlOverflow = html.style.overflow;
        savedBodyStyle = body.getAttribute("style") ?? "";

        const scrollbarWidth = window.innerWidth - html.clientWidth;

        html.style.overflow = "hidden";
        body.dataset.modalScrollLocked = "true";
        body.style.position = "fixed";
        body.style.top = `-${savedScrollY}px`;
        body.style.left = "0";
        body.style.right = "0";
        body.style.width = "100%";
        body.style.overflow = "hidden";
        if (scrollbarWidth > 0) {
            body.style.paddingRight = `${scrollbarWidth}px`;
        }
    } else {
        if (body.dataset.modalScrollLocked !== "true") return;

        html.style.overflow = savedHtmlOverflow;
        if (savedBodyStyle) {
            body.setAttribute("style", savedBodyStyle);
        } else {
            body.removeAttribute("style");
        }
        delete body.dataset.modalScrollLocked;
        window.scrollTo(0, savedScrollY);
    }
}

watch(noteToDelete, (val) => {
    lockBackgroundScroll(Boolean(val));
});

function handleKeydown(e: KeyboardEvent) {
    if (e.key === "Escape" && noteToDelete.value) {
        cancelDelete();
    }
}

let observer: IntersectionObserver | null = null;

const vReveal: Directive<HTMLElement, number | undefined> = {
    mounted(el, binding) {
        const delayMs = binding.value ?? 0;
        el.style.setProperty("--stagger-delay", `${delayMs}ms`);
        el.classList.add("reveal-item");

        if (!observer) {
            observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add("is-visible");
                            observer?.unobserve(entry.target);
                        }
                    }
                },
                { threshold: 0.12, rootMargin: "0px 0px -24px 0px" },
            );
        }

        observer.observe(el);

        requestAnimationFrame(() => {
            if (!el.isConnected) return;
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                window.setTimeout(() => {
                    el.classList.add("is-visible");
                    observer?.unobserve(el);
                }, delayMs);
            }
        });
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

const unsubStart = router.on("start", (event) => {
    const targetUrl = event.detail.visit.url;
    if (targetUrl.pathname === window.location.pathname && targetUrl.hash) {
        return;
    }
    isNavigating.value = true;
});

const unsubFinish = router.on("finish", () => {
    isNavigating.value = false;
});

const unsubError = router.on("error", () => {
    isNavigating.value = false;
});

onMounted(() => {
    isNavigating.value = false;
    window.addEventListener("keydown", handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener("keydown", handleKeydown);
    lockBackgroundScroll(false);
    observer?.disconnect();
    unsubStart();
    unsubFinish();
    unsubError();
});
</script>

<template>
    <Head title="Notes — StudySync" />

    <!-- Top Page Transition Bar -->
    <div
        v-if="isNavigating"
        class="fixed inset-x-0 top-0 z-[70] h-0.5 overflow-hidden bg-[#0F1F42]/30"
    >
        <div
            class="ss-bar-slide h-full w-1/3 bg-gradient-to-r from-transparent via-[#D4A843] to-[#E0B756]"
        />
    </div>

    <div class="page-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-5xl space-y-6 p-6 sm:p-8">
            <!-- Header -->
            <div
                v-reveal="0"
                class="flex flex-wrap items-start justify-between gap-4"
            >
                <div>
                    <div
                        class="mb-1.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-[#B88B28]"
                    >
                        <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                        Catatan Kuliah
                    </div>
                    <h1
                        class="font-serif text-3xl font-semibold tracking-tight text-[#0F1F42]"
                    >
                        Notes
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Capture ideas, thoughts, and project notes.
                    </p>
                </div>
                <button
                    type="button"
                    @click="showForm = !showForm"
                    class="inline-flex items-center gap-2 rounded-md bg-[#D4A843] px-4 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                >
                    <Plus class="h-4 w-4" />
                    New Note
                </button>
            </div>

            <!-- Form -->
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div
                    v-if="showForm"
                    class="space-y-4 rounded-xl border border-[#D4A843]/40 bg-white p-5 shadow-sm"
                >
                    <div
                        class="flex items-center justify-between border-b border-slate-100 pb-3"
                    >
                        <h2
                            class="font-serif text-lg font-semibold text-[#0F1F42]"
                        >
                            New Note
                        </h2>
                        <button
                            type="button"
                            @click="showForm = false"
                            class="text-slate-400 transition-colors hover:text-[#0F1F42]"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-slate-600"
                                >Title *</label
                            >
                            <input
                                v-model="form.title"
                                placeholder="Note title"
                                class="w-full rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                            />
                            <p
                                v-if="form.errors.title"
                                class="text-xs text-rose-600"
                            >
                                {{ form.errors.title }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium text-slate-600"
                                >Type</label
                            >
                            <Dropdown
                                v-model="form.type"
                                :options="typeOptions"
                                :menu-width="200"
                                class="w-full"
                            />
                        </div>

                        <!-- Project selector (muncul kalau tipe project/task) -->
                        <div v-if="form.type !== 'personal'" class="space-y-1">
                            <label class="text-xs font-medium text-slate-600"
                                >Project *</label
                            >
                            <Dropdown
                                v-model="form.project_id"
                                :options="projectOptions"
                                placeholder="Select project..."
                                :menu-width="260"
                                class="w-full"
                            />
                        </div>

                        <!-- Task selector (muncul kalau tipe task) -->
                        <div v-if="form.type === 'task'" class="space-y-1">
                            <label class="text-xs font-medium text-slate-600"
                                >Task *</label
                            >
                            <Dropdown
                                v-model="form.task_id"
                                :options="taskOptions"
                                placeholder="Select task..."
                                :menu-width="260"
                                class="w-full"
                            />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium text-slate-600"
                            >Content</label
                        >
                        <textarea
                            v-model="form.content"
                            placeholder="Write your note here..."
                            rows="4"
                            class="w-full rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        />
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            @click="showForm = false"
                            class="rounded-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="rounded-md bg-[#0F1F42] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#162B5A] active:scale-95 disabled:opacity-50"
                        >
                            Save Note
                        </button>
                    </div>
                </div>
            </Transition>

            <!-- Search -->
            <div v-reveal="80" class="relative">
                <Search
                    class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                />
                <input
                    v-model="search"
                    placeholder="Search notes..."
                    class="w-full rounded-md border border-slate-200/90 bg-white py-2 pl-9 pr-4 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                />
            </div>

            <!-- Tabs -->
            <div
                v-reveal="140"
                class="flex w-fit flex-wrap gap-1 rounded-lg border border-slate-200/80 bg-white p-1 shadow-sm"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.label"
                    type="button"
                    @click="switchTab(tab.value)"
                    class="rounded-md px-3.5 py-1.5 text-sm transition-all duration-200 active:scale-95"
                    :class="
                        typeFilter === tab.value
                            ? 'bg-[#0F1F42] font-medium text-[#E0B756] shadow-sm'
                            : 'text-slate-600 hover:bg-[#FBF8F1] hover:text-[#0F1F42]'
                    "
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Empty state -->
            <div
                v-if="filtered.length === 0"
                v-reveal="180"
                class="rounded-xl border border-dashed border-slate-300 bg-white/70 p-10 text-center text-sm text-slate-500"
            >
                No notes found.
            </div>

            <!-- Grid -->
            <div class="grid gap-4 sm:grid-cols-2">
                <div
                    v-for="(n, idx) in filtered"
                    :key="n.id"
                    v-reveal="Math.min(idx * 70, 350)"
                    class="group block space-y-3 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5 transition-all duration-300 hover:-translate-y-1 hover:border-[#D4A843]/60 hover:shadow-lg hover:shadow-[#0F1F42]/5"
                >
                    <!-- Type badge + pin indicator -->
                    <div class="flex items-center justify-between">
                        <span
                            class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide"
                            :class="typeStyle[n.type]"
                        >
                            {{ typeLabel[n.type] }}
                        </span>
                        <Pin
                            v-if="n.is_pinned"
                            class="h-3.5 w-3.5 text-[#B88B28]"
                        />
                    </div>

                    <!-- Title & content -->
                    <div>
                        <Link
                            :href="`/notes/${n.id}`"
                            class="font-serif text-lg font-semibold text-[#0F1F42] transition-colors hover:text-[#B88B28]"
                        >
                            <h3>{{ n.title }}</h3>
                        </Link>
                        <p
                            v-if="n.content"
                            class="mt-1 line-clamp-2 text-sm leading-relaxed text-slate-600"
                        >
                            {{ n.content }}
                        </p>
                    </div>

                    <!-- Footer -->
                    <div
                        class="flex items-center justify-between border-t border-slate-100 pt-3"
                    >
                        <div
                            class="flex items-center gap-1.5 text-xs text-slate-500"
                        >
                            <FolderKanban
                                v-if="n.type === 'project'"
                                class="h-3.5 w-3.5 text-[#B88B28]"
                            />
                            <NotebookPen
                                v-else-if="n.type === 'task'"
                                class="h-3.5 w-3.5 text-[#B88B28]"
                            />
                            <span>
                                {{
                                    n.type === "task" && n.task_title
                                        ? n.task_title
                                        : n.project_name
                                }}
                            </span>
                        </div>

                        <div
                            class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100"
                        >
                            <Link
                                :href="`/notes/${n.id}`"
                                class="rounded-md p-1.5 text-slate-500 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
                                title="Edit"
                            >
                                <Pencil class="h-3.5 w-3.5" />
                            </Link>
                            <button
                                type="button"
                                @click="togglePin(n)"
                                class="rounded-md p-1.5 text-slate-500 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
                                :title="n.is_pinned ? 'Unpin' : 'Pin'"
                            >
                                <PinOff
                                    v-if="n.is_pinned"
                                    class="h-3.5 w-3.5"
                                />
                                <Pin v-else class="h-3.5 w-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="deleteNote(n)"
                                class="rounded-md p-1.5 text-slate-500 transition-colors hover:bg-rose-50 hover:text-rose-600"
                                title="Delete"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>

                        <span class="text-xs text-slate-400 group-hover:hidden">
                            {{ formatUpdated(n.updated_at) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Delete Confirmation Modal -->
            <Teleport to="body">
                <Transition
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="noteToDelete"
                        class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto overscroll-none touch-none bg-[#0B1730]/60 p-4 backdrop-blur-sm"
                        @click.self="cancelDelete"
                    >
                        <div
                            class="touch-auto w-full max-w-md space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl"
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="delete-modal-title"
                        >
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600"
                            >
                                <Trash2 class="h-6 w-6" />
                            </div>

                            <div class="space-y-2">
                                <h2
                                    id="delete-modal-title"
                                    class="font-serif text-xl font-semibold text-[#0F1F42]"
                                >
                                    Delete Note?
                                </h2>

                                <p
                                    class="text-sm leading-relaxed text-slate-600"
                                >
                                    Are you sure you want to delete
                                    <span class="font-semibold text-[#0F1F42]">
                                        "{{ noteToDelete.title }}" </span
                                    >? This action cannot be undone.
                                </p>
                            </div>

                            <div class="flex justify-end gap-3 pt-2">
                                <button
                                    type="button"
                                    @click="cancelDelete"
                                    :disabled="deletingNoteId !== null"
                                    class="rounded-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 disabled:opacity-50"
                                >
                                    Cancel
                                </button>

                                <button
                                    type="button"
                                    @click="confirmDelete"
                                    :disabled="deletingNoteId !== null"
                                    class="flex items-center gap-2 rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-rose-700 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <Trash2 class="h-4 w-4" />
                                    {{
                                        deletingNoteId !== null
                                            ? "Deleting..."
                                            : "Delete Note"
                                    }}
                                </button>
                            </div>
                        </div>
                    </div>
                </Transition>
            </Teleport>
        </div>
    </div>
</template>

<style scoped>
@keyframes ssPageEnter {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes ssBarSlide {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(350%);
    }
}

.page-enter {
    animation: ssPageEnter 0.38s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.ss-bar-slide {
    animation: ssBarSlide 0.9s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}

.reveal-item {
    opacity: 0;
    transform: translateY(14px);
    transition:
        opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--stagger-delay, 0ms);
}

.reveal-item.is-visible {
    opacity: 1;
    transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
    .page-enter,
    .ss-bar-slide,
    .reveal-item {
        animation: none !important;
        transition: none !important;
        opacity: 1 !important;
        transform: none !important;
    }
}
</style>