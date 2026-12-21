<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { ArrowLeft, Pin, PinOff, Trash2 } from "lucide-vue-next";
import { toast } from "vue-sonner";
import { onBeforeUnmount, onMounted, ref, type Directive } from "vue";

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

const form = useForm({
    title: props.note.title,
    content: props.note.content ?? "",
    type: props.note.type,
});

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

function save() {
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
});

onBeforeUnmount(() => {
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
        <div class="ss-bar-slide h-full w-1/3 bg-gradient-to-r from-transparent via-[#D4A843] to-[#E0B756]" />
    </div>

    <div class="page-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-3xl space-y-6 p-6 sm:p-8">
            <!-- Top bar -->
            <div v-reveal="0" class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/notes"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-[#0F1F42]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Back to Notes
                </Link>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="togglePin"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-medium transition-all duration-200 active:scale-95"
                        :class="
                            note.is_pinned
                                ? 'border-[#D4A843]/60 bg-[#D4A843]/15 text-[#9C731B]'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-[#D4A843]/50 hover:text-[#0F1F42]'
                        "
                    >
                        <Pin v-if="!note.is_pinned" class="h-3.5 w-3.5" />
                        <PinOff v-else class="h-3.5 w-3.5" />
                        {{ note.is_pinned ? "Unpin" : "Pin" }}
                    </button>

                    <button
                        type="button"
                        @click="destroy"
                        class="inline-flex items-center gap-1.5 rounded-md border border-rose-200 bg-white px-3 py-1.5 text-xs font-medium text-rose-600 transition-all duration-200 hover:bg-rose-50 active:scale-95"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Delete
                    </button>
                </div>
            </div>

            <!-- Editor card -->
            <div
                v-reveal="80"
                class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm shadow-slate-900/5 transition-colors focus-within:border-[#D4A843]/60"
            >
                <!-- Type badge + project info -->
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide"
                        :class="typeStyle[note.type]"
                    >
                        {{ typeLabel[note.type] }}
                    </span>
                    <span class="text-xs text-slate-500">
                        {{ note.project.name }}
                        <span v-if="note.task"> · {{ note.task.title }}</span>
                    </span>
                </div>

                <!-- Title -->
                <input
                    v-model="form.title"
                    placeholder="Note title"
                    class="w-full bg-transparent font-serif text-2xl font-semibold text-[#0F1F42] placeholder:text-slate-400 focus:outline-none"
                />

                <div class="border-t border-slate-100" />

                <!-- Content -->
                <textarea
                    v-model="form.content"
                    placeholder="Start writing your note here..."
                    rows="16"
                    class="w-full resize-none bg-transparent text-sm leading-relaxed text-[#111D35] placeholder:text-slate-400 focus:outline-none"
                />
            </div>

            <!-- Save button + status -->
            <div v-reveal="160" class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-500">
                    Last updated
                    {{ new Date(note.updated_at).toLocaleString("id-ID") }}
                </p>
                <button
                    type="button"
                    @click="save"
                    :disabled="form.processing || !form.isDirty"
                    class="rounded-md bg-[#D4A843] px-5 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm"
                >
                    {{ form.processing ? "Saving..." : "Save Changes" }}
                </button>
            </div>

            <!-- Delete Confirmation Modal -->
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
                    class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B1730]/60 p-4 backdrop-blur-sm"
                    @click.self="cancelDelete"
                >
                    <div
                        class="w-full max-w-md space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl"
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
                                    "{{ note.title }}" </span
                                >? This action cannot be undone.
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