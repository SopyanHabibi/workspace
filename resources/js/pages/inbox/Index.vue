<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, FolderKanban, Inbox, Plus, X } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, type Directive } from 'vue';
import DatePicker from '@/components/DatePicker.vue';

interface WorkItem {
    id: number;
    title: string;
    brief: string | null;
    deadline: string | null;
    status: 'draft' | 'planned' | 'converted';
    project_id: number | null;
    created_at: string;
}

defineProps<{ items: WorkItem[] }>();

const showForm = ref(false);
const isNavigating = ref(false);

const form = useForm({
    title: '',
    brief: '',
    deadline: '',
});

const statusStyle: Record<string, string> = {
    draft: 'border border-slate-200 bg-slate-100 text-slate-600',
    planned: 'border border-amber-200 bg-amber-50 text-amber-800',
    converted: 'border border-emerald-200 bg-emerald-50 text-emerald-700',
};

const statusLabel: Record<string, string> = {
    draft: 'Draft',
    planned: 'Planned',
    converted: 'Converted',
};

function submit() {
    form.post('/inbox', {
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
}

function formatDate(value: string | null): string {
    if (!value) return 'No deadline';
    return new Date(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

let observer: IntersectionObserver | null = null;

const vReveal: Directive<HTMLElement, number | undefined> = {
    mounted(el, binding) {
        const delayMs = binding.value ?? 0;
        el.style.setProperty('--stagger-delay', `${delayMs}ms`);
        el.classList.add('reveal-item');

        if (!observer) {
            observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer?.unobserve(entry.target);
                        }
                    }
                },
                { threshold: 0.12, rootMargin: '0px 0px -24px 0px' },
            );
        }

        observer.observe(el);

        // Fallback untuk elemen yang sudah di viewport saat pindah halaman
        requestAnimationFrame(() => {
            if (!el.isConnected) return;
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                window.setTimeout(() => {
                    el.classList.add('is-visible');
                    observer?.unobserve(el);
                }, delayMs);
            }
        });
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

const unsubStart = router.on('start', (event) => {
    const targetUrl = event.detail.visit.url;
    if (targetUrl.pathname === window.location.pathname && targetUrl.hash) {
        return;
    }
    isNavigating.value = true;
});

const unsubFinish = router.on('finish', () => {
    isNavigating.value = false;
});

const unsubError = router.on('error', () => {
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
    <Head title="Work Inbox — StudySync" />

    <!-- Top Page Transition Bar -->
    <div
        v-if="isNavigating"
        class="fixed inset-x-0 top-0 z-[70] h-0.5 overflow-hidden bg-[#0F1F42]/30"
    >
        <div class="ss-bar-slide h-full w-1/3 bg-gradient-to-r from-transparent via-[#D4A843] to-[#E0B756]" />
    </div>

    <div class="page-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-5xl space-y-6 p-6 sm:p-8">
            <!-- Header -->
            <div v-reveal="0" class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="mb-1.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#B88B28]">
                        <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                        Penampungan Ide
                    </div>
                    <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#0F1F42] sm:text-3xl">
                        Work Inbox
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Capture new work here, then turn it into a structured project.
                    </p>
                </div>

                <button
                    type="button"
                    @click="showForm = !showForm"
                    class="inline-flex items-center justify-center gap-2 rounded-md bg-[#D4A843] px-4 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                >
                    <Plus class="h-4 w-4" />
                    New Work
                </button>
            </div>

            <!-- Form tambah item (muncul saat showForm true) -->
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
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="font-serif text-lg font-semibold text-[#0F1F42]">
                            New Work
                        </h2>
                        <button
                            type="button"
                            @click="showForm = false"
                            class="rounded-lg p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-[#0F1F42]"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            What needs to be done? *
                        </label>
                        <input
                            v-model="form.title"
                            placeholder="e.g. Build a simple company website"
                            class="!h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-[#0F1F42] placeholder:text-slate-400 transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        />
                        <p v-if="form.errors.title" class="text-xs text-red-600">
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Brief / instructions
                        </label>
                        <textarea
                            v-model="form.brief"
                            rows="4"
                            placeholder="Describe the goal, requirements, constraints, and any reference material you have."
                            class="w-full rounded-lg border border-slate-300 bg-white p-3.5 text-sm text-[#0F1F42] placeholder:text-slate-400 transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Deadline
                        </label>
                        <DatePicker
                            v-model="form.deadline"
                            class="!h-11 rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-[#0F1F42] transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button
                            type="button"
                            @click="showForm = false"
                            class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="rounded-md bg-[#D4A843] px-4 py-2 text-sm font-semibold text-[#0F1F42] transition-colors hover:bg-[#E0B756] active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Add to Inbox
                        </button>
                    </div>
                </div>
            </Transition>

            <!-- Empty state -->
            <div
                v-if="items.length === 0"
                v-reveal="80"
                class="flex flex-col items-center gap-2.5 rounded-xl border border-dashed border-slate-300 bg-white/70 p-12 text-center"
            >
                <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28]">
                    <Inbox class="h-5 w-5" />
                </div>
                <p class="text-sm text-slate-500">
                    Your inbox is empty. Add the first piece of work.
                </p>
            </div>

            <!-- Inbox list -->
            <div class="grid gap-4 sm:grid-cols-2">
                <Link
                    v-for="(item, idx) in items"
                    :key="item.id"
                    v-reveal="Math.min(idx * 70, 350)"
                    :href="`/inbox/${item.id}`"
                    class="group block space-y-3 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-serif text-base font-semibold text-[#0F1F42] transition-colors group-hover:text-[#9A721C]">
                            {{ item.title }}
                        </h3>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="statusStyle[item.status] ?? statusStyle.draft"
                        >
                            {{ statusLabel[item.status] ?? statusLabel.draft }}
                        </span>
                    </div>

                    <p
                        v-if="item.brief"
                        class="line-clamp-2 text-sm text-slate-500"
                    >
                        {{ item.brief }}
                    </p>

                    <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                        <span class="flex items-center gap-1.5">
                            <CalendarDays class="h-3.5 w-3.5 text-[#B88B28]" />
                            {{ formatDate(item.deadline) }}
                        </span>
                        <span
                            v-if="item.project_id"
                            class="flex items-center gap-1.5 font-semibold text-[#0F1F42]"
                        >
                            <FolderKanban class="h-3.5 w-3.5 text-[#B88B28]" />
                            Project created
                        </span>
                    </div>
                </Link>
            </div>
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