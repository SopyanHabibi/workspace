<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
    ArrowLeft,
    Check,
    Eye,
    FileText,
    FolderKanban,
    NotebookPen,
    PenLine,
    Pin,
    PinOff,
    Trash2,
} from "lucide-vue-next";
import TurndownService from "turndown";
import {
    computed,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
    type Directive,
} from "vue";
import { toast } from "vue-sonner";
import TiptapEditor from "@/components/TiptapEditor.vue";
import { markdownToEditorHtml } from "@/lib/markdown";

interface NoteDetail {
    id: number;
    title: string;
    content: string | null;
    type: "personal" | "project" | "task";
    is_pinned: boolean;
    project: { id: number; name: string };
    task: { id: number; title: string } | null;
    updated_at: string;
}

const props = defineProps<{ note: NoteDetail }>();

const showDeleteModal = ref(false);
const deleting = ref(false);
const isNavigating = ref(false);
const mode = ref<"edit" | "preview">("edit");

const form = useForm({
    title: props.note.title,
    content: props.note.content ?? "",
    type: props.note.type,
});

const turndown = new TurndownService({
    headingStyle: "atx",
    codeBlockStyle: "fenced",
});

function looksLikeHtml(value: string): boolean {
    return /<\/?[a-z][\s\S]*>/i.test(value.trim());
}

function toEditorHtml(raw: string): string {
    if (!raw.trim()) return "";
    return looksLikeHtml(raw) ? raw : markdownToEditorHtml(raw);
}

const editorHtml = ref(toEditorHtml(form.content));
let syncingFromForm = false;

watch(editorHtml, (html) => {
    if (syncingFromForm) return;
    form.content = html.trim() ? turndown.turndown(html) : "";
});

function syncEditorFromForm() {
    syncingFromForm = true;
    editorHtml.value = toEditorHtml(form.content);
    queueMicrotask(() => {
        syncingFromForm = false;
    });
}

const typeStyle: Record<string, string> = {
    personal: "border border-purple-200 bg-purple-50 text-purple-700",
    project: "border border-[#D4A843]/40 bg-[#D4A843]/15 text-[#9C731B]",
    task: "border border-orange-200 bg-orange-50 text-orange-700",
};

const typeLabel: Record<string, string> = {
    personal: "Personal Note",
    project: "Project Note",
    task: "Task Note",
};

const stats = computed(() => {
    const plain = editorHtml.value
        .replace(/<[^>]+>/g, " ")
        .replace(/ /gi, " ")
        .trim();
    const words = plain ? plain.split(/\s+/).length : 0;
    const chars = plain.length;
    return { words, chars };
});

function discardChanges() {
    form.title = props.note.title;
    form.content = props.note.content ?? "";
    form.type = props.note.type;
    syncEditorFromForm();
}

function save() {
    if (mode.value === "edit") {
        form.content = editorHtml.value.trim()
            ? turndown.turndown(editorHtml.value)
            : "";
    }

    form.patch(`/notes/${props.note.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success("Note saved successfully.");
        },
    });
}

function togglePin() {
    const wasPinned = props.note.is_pinned;

    router.patch(
        `/notes/${props.note.id}/pin`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(wasPinned ? "Note unpinned." : "Note pinned.");
            },
        },
    );
}

function destroy() {
    showDeleteModal.value = true;
}

function cancelDelete() {
    if (deleting.value) return;

    showDeleteModal.value = false;
}

function confirmDelete() {
    if (deleting.value) return;

    deleting.value = true;

    router.delete(`/notes/${props.note.id}`, {
        onSuccess: () => {
            showDeleteModal.value = false;
            toast.success("Note deleted successfully.");
        },
        onFinish: () => {
            deleting.value = false;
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

watch(showDeleteModal, (val) => {
    lockBackgroundScroll(Boolean(val));
});

function handleKeydown(e: KeyboardEvent) {
    if (e.key === "Escape" && showDeleteModal.value) {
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
    <Head :title="`${note.title} — StudySync`" />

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
        <div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
            <!-- Top navigation & actions -->
            <div v-reveal="0" class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/notes"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200/90 bg-white px-3.5 py-2 text-sm font-medium text-[#0F1F42] shadow-sm shadow-slate-900/5 transition-all hover:border-[#D4A843]/60 hover:bg-[#FBF8F1]"
                >
                    <ArrowLeft class="h-4 w-4 text-[#B88B28]" />
                    Back to Notes
                </Link>

                <div class="flex items-center gap-2">
                    <div class="flex rounded-lg border border-slate-200/90 bg-white p-0.5 shadow-sm shadow-slate-900/5">
                        <button
                            type="button"
                            @click="mode = 'edit'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                mode === 'edit'
                                    ? 'bg-[#0F1F42] text-[#E0B756]'
                                    : 'text-slate-600 hover:text-[#0F1F42]'
                            "
                        >
                            <PenLine class="h-3.5 w-3.5" />
                            Edit
                        </button>
                        <button
                            type="button"
                            @click="mode = 'preview'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                mode === 'preview'
                                    ? 'bg-[#0F1F42] text-[#E0B756]'
                                    : 'text-slate-600 hover:text-[#0F1F42]'
                            "
                        >
                            <Eye class="h-3.5 w-3.5" />
                            Read
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="togglePin"
                        class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-medium shadow-sm shadow-slate-900/5 transition-all active:scale-95"
                        :class="
                            note.is_pinned
                                ? 'border-[#D4A843]/60 bg-[#D4A843]/15 text-[#9C731B]'
                                : 'border-slate-200/90 bg-white text-slate-600 hover:border-[#D4A843]/50 hover:text-[#0F1F42]'
                        "
                    >
                        <Pin v-if="!note.is_pinned" class="h-3.5 w-3.5" />
                        <PinOff v-else class="h-3.5 w-3.5" />
                        {{ note.is_pinned ? "Pinned" : "Pin" }}
                    </button>

                    <button
                        type="button"
                        @click="destroy"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs font-medium text-rose-600 shadow-sm shadow-slate-900/5 transition-all hover:bg-rose-50 active:scale-95"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Delete
                    </button>
                </div>
            </div>

            <!-- Context / Metadata Banner -->
            <div
                v-reveal="60"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-white/90 px-5 py-3.5 shadow-sm shadow-slate-900/5"
            >
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <span
                        class="rounded-full px-2.5 py-0.5 font-semibold uppercase tracking-wide"
                        :class="typeStyle[note.type]"
                    >
                        {{ typeLabel[note.type] }}
                    </span>

                    <span class="inline-flex items-center gap-1.5 font-medium text-[#0F1F42]">
                        <FolderKanban class="h-3.5 w-3.5 text-[#B88B28]" />
                        {{ note.project.name }}
                    </span>

                    <span
                        v-if="note.task"
                        class="inline-flex items-center gap-1.5 text-slate-600"
                    >
                        <NotebookPen class="h-3.5 w-3.5 text-[#B88B28]" />
                        {{ note.task.title }}
                    </span>
                </div>

                <div class="flex items-center gap-3 text-xs text-slate-500">
                    <span>{{ stats.words }} words · {{ stats.chars }} chars</span>
                    <span class="hidden sm:inline">·</span>
                    <span class="hidden sm:inline">
                        Updated {{ new Date(note.updated_at).toLocaleString("id-ID") }}
                    </span>
                </div>
            </div>

            <!-- Writing / Reading Desk -->
            <div
                v-reveal="120"
                class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/5 transition-colors focus-within:border-[#D4A843]/60"
            >
                <div class="border-b border-slate-100 bg-[#FBF8F1]/60 px-6 py-5 sm:px-8">
                    <div class="mb-2 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#B88B28]">
                        <FileText class="h-3.5 w-3.5" />
                        {{ mode === "edit" ? "Editing Note" : "Reading View" }}
                    </div>
                    <input
                        v-if="mode === 'edit'"
                        v-model="form.title"
                        placeholder="Untitled note..."
                        class="w-full bg-transparent font-serif text-2xl font-semibold tracking-tight text-[#0F1F42] placeholder:text-slate-400 focus:outline-none sm:text-3xl"
                    />
                    <h1
                        v-else
                        class="font-serif text-2xl font-semibold tracking-tight text-[#0F1F42] sm:text-3xl"
                    >
                        {{ form.title || "Untitled note" }}
                    </h1>
                    <p v-if="form.errors.title" class="mt-1.5 text-xs text-rose-600">
                        {{ form.errors.title }}
                    </p>
                </div>

                <div class="note-editor-shell min-h-[420px]">
                    <div v-if="mode === 'edit'" class="h-[520px]">
                        <TiptapEditor v-model="editorHtml" @save="save" />
                    </div>
                    <div
                        v-else
                        class="md min-h-[340px] px-6 py-6 text-[15px] leading-7 text-[#111D35] sm:px-8"
                    >
                        <div v-if="editorHtml.trim()" v-html="editorHtml" />
                        <p v-else class="italic text-slate-400">
                            No content yet. Switch to Edit to start writing.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Sticky Save Bar -->
            <div
                v-reveal="180"
                class="sticky bottom-4 z-30 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/90 bg-white/95 px-5 py-3 shadow-lg shadow-[#0F1F42]/10 backdrop-blur-md"
            >
                <div class="flex items-center gap-2 text-xs">
                    <span
                        class="inline-flex h-2 w-2 rounded-full"
                        :class="form.isDirty ? 'bg-[#D4A843]' : 'bg-emerald-500'"
                    />
                    <span v-if="form.isDirty" class="font-medium text-[#0F1F42]">
                        Unsaved changes
                    </span>
                    <span v-else class="inline-flex items-center gap-1 text-slate-500">
                        <Check class="h-3.5 w-3.5 text-emerald-600" />
                        All changes saved
                    </span>
                </div>

                <div class="flex items-center gap-2.5">
                    <button
                        v-if="form.isDirty"
                        type="button"
                        @click="discardChanges"
                        :disabled="form.processing"
                        class="rounded-md border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-50 disabled:opacity-50"
                    >
                        Discard
                    </button>

                    <button
                        type="button"
                        @click="save"
                        :disabled="form.processing || !form.isDirty"
                        class="rounded-md bg-[#D4A843] px-5 py-2 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-200 hover:bg-[#E0B756] active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ form.processing ? "Saving..." : "Save Changes" }}
                    </button>
                </div>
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
                v-if="showDeleteModal"
                class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto overscroll-none touch-none bg-[#0B1730]/60 p-4 backdrop-blur-sm"
                @click.self="cancelDelete"
            >
                <div
                    class="w-full max-w-md touch-auto space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl"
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

                        <p class="text-sm leading-relaxed text-slate-600">
                            Are you sure you want to delete
                            <span class="font-semibold text-[#0F1F42]">
                                "{{ note.title }}"
                            </span>? This action cannot be undone.
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="cancelDelete"
                            :disabled="deleting"
                            class="rounded-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 disabled:opacity-50"
                        >
                            Cancel
                        </button>

                        <button
                            type="button"
                            @click="confirmDelete"
                            :disabled="deleting"
                            class="flex items-center gap-2 rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-rose-700 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Trash2 class="h-4 w-4" />
                            {{ deleting ? "Deleting..." : "Delete Note" }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.note-editor-shell :deep(.bg-background) {
    background-color: #ffffff;
}

.note-editor-shell :deep(.bg-muted\/30) {
    background-color: #fbf8f1;
}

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