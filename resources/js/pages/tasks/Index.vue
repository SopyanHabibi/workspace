<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { FolderKanban, ListTodo } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, type Directive } from 'vue';

interface TaskRow {
    id: number;
    title: string;
    status: 'todo' | 'in_progress' | 'done';
    importance: number;
    due_at: string | null;
    project_id: number;
    project_name: string;
    priority_level: 'overdue' | 'urgent' | 'soon' | 'normal' | 'done' | 'blocked';
}

defineProps<{ tasks: TaskRow[]; statusFilter: string | null }>();

const isNavigating = ref(false);

const filterOptions: { label: string; value: string | null }[] = [
    { label: 'Semua', value: null },
    { label: 'To do', value: 'todo' },
    { label: 'Dikerjakan', value: 'in_progress' },
    { label: 'Selesai', value: 'done' },
];

const levelStyle: Record<TaskRow['priority_level'], string> = {
    overdue: 'border border-rose-200 bg-rose-50 text-rose-700',
    urgent: 'border border-orange-200 bg-orange-50 text-orange-700',
    soon: 'border border-[#D4A843]/40 bg-[#D4A843]/15 text-[#9C731B]',
    normal: 'border border-slate-200 bg-slate-100 text-slate-600',
    done: 'border border-emerald-200 bg-emerald-50 text-emerald-700',
    blocked: 'border border-slate-200 bg-slate-100 text-slate-500',
};

const levelLabel: Record<TaskRow['priority_level'], string> = {
    overdue: 'Terlambat',
    urgent: 'Mendesak',
    soon: 'Segera',
    normal: 'Normal',
    done: 'Selesai',
    blocked: 'Block',
};

function formatDue(value: string | null): string {
    if (!value) return 'Tanpa deadline';
    return new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
}

function filterBy(status: string | null) {
    router.get('/tasks', status ? { status } : {}, { preserveState: true });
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
    <Head title="Semua Tugas — StudySync" />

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
            <div v-reveal="0" class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="mb-1.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-[#B88B28]">
                        <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                        Daftar Tugas
                    </div>
                    <h1 class="font-serif text-3xl font-semibold tracking-tight text-[#0F1F42]">
                        Semua Tugas
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Pantau tenggat waktu dan status tugas dari seluruh project.
                    </p>
                </div>

                <div class="inline-flex items-center gap-2 rounded-lg border border-slate-200/80 bg-white px-3.5 py-2 text-xs font-medium text-[#0F1F42] shadow-sm">
                    <ListTodo class="h-4 w-4 text-[#B88B28]" />
                    <span>{{ tasks.length }} tugas</span>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div v-reveal="80" class="flex w-fit flex-wrap items-center gap-1 rounded-lg border border-slate-200/80 bg-white p-1 shadow-sm">
                <button
                    v-for="opt in filterOptions"
                    :key="opt.value ?? 'all'"
                    type="button"
                    @click="filterBy(opt.value)"
                    class="rounded-md px-3.5 py-1.5 text-sm transition-all duration-200 active:scale-95"
                    :class="
                        statusFilter === opt.value
                            ? 'bg-[#0F1F42] font-medium text-[#E0B756] shadow-sm'
                            : 'text-slate-600 hover:bg-[#FBF8F1] hover:text-[#0F1F42]'
                    "
                >
                    {{ opt.label }}
                </button>
            </div>

            <!-- Empty state -->
            <div
                v-if="tasks.length === 0"
                v-reveal="120"
                class="rounded-xl border border-dashed border-slate-300 bg-white/70 p-10 text-center text-sm text-slate-500"
            >
                Tidak ada tugas.
            </div>

            <!-- Task list -->
            <div v-else class="space-y-3">
                <Link
                    v-for="(t, idx) in tasks"
                    :key="t.id"
                    v-reveal="Math.min(idx * 65, 325)"
                    :href="`/projects/${t.project_id}`"
                    class="group flex items-center justify-between gap-4 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/5 transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md"
                >
                    <div class="flex min-w-0 items-center gap-3.5">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-105"
                        >
                            <FolderKanban class="h-4 w-4" />
                        </div>
                        <div class="min-w-0">
                            <p
                                class="truncate font-serif text-base font-semibold text-[#0F1F42] transition-colors group-hover:text-[#B88B28]"
                                :class="{ 'text-slate-400 line-through': t.status === 'done' }"
                            >
                                {{ t.title }}
                            </p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">
                                {{ t.project_name }} · {{ formatDue(t.due_at) }}
                            </p>
                        </div>
                    </div>

                    <span
                        class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="levelStyle[t.priority_level]"
                    >
                        {{ levelLabel[t.priority_level] }}
                    </span>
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