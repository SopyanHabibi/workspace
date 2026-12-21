<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    FolderKanban,
    Plus,
    Search,
    SlidersHorizontal,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, type Directive } from 'vue';
import DatePicker from '@/components/DatePicker.vue';

interface Project {
    id: number;
    name: string;
    description: string | null;
    status: string;
    due_date: string | null;
    tasks_count: number;
    done_tasks_count: number;
    in_progress_count: number;
}

const props = defineProps<{
    projects: Project[];
    statusFilter: string | null;
    stats: { total: number; in_progress: number; completed: number };
}>();

const search = ref('');
const showForm = ref(false);
const isNavigating = ref(false);

const form = useForm({
    name: '',
    description: '',
    due_date: '',
});

const tabs = [
    { label: 'All Projects', value: null },
    { label: 'In Progress', value: 'active' },
    { label: 'Completed', value: 'completed' },
    { label: 'Archived', value: 'archived' },
];

const filtered = computed(() =>
    props.projects.filter(
        (p) =>
            p.name.toLowerCase().includes(search.value.toLowerCase()) ||
            (p.description ?? '').toLowerCase().includes(search.value.toLowerCase()),
    ),
);

function switchTab(value: string | null) {
    router.get('/projects', value ? { status: value } : {}, { preserveState: true });
}

function progress(p: Project): number {
    return p.tasks_count
        ? Math.round((p.done_tasks_count / p.tasks_count) * 100)
        : 0;
}

function submit() {
    form.post('/projects', {
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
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
    <Head title="Projects — StudySync" />

    <!-- Top Page Transition Bar -->
    <div
        v-if="isNavigating"
        class="fixed inset-x-0 top-0 z-[70] h-0.5 overflow-hidden bg-[#0F1F42]/30"
    >
        <div class="ss-bar-slide h-full w-1/3 bg-gradient-to-r from-transparent via-[#D4A843] to-[#E0B756]" />
    </div>

    <div class="page-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-6xl space-y-6 p-6">
            <!-- Header -->
            <div v-reveal="0" class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="mb-1.5 flex items-center gap-2.5 text-xs font-semibold uppercase tracking-[0.2em] text-[#B88B28]">
                        <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                        Workspace Project
                    </div>
                    <h1 class="font-serif text-3xl font-semibold tracking-tight text-[#0F1F42]">
                        Projects
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Manage and track all your academic projects.
                    </p>
                </div>
                <button
                    type="button"
                    @click="showForm = !showForm"
                    class="inline-flex items-center gap-2 rounded-md bg-[#D4A843] px-4 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                >
                    <Plus class="h-4 w-4" />
                    New Project
                </button>
            </div>

            <!-- Form tambah proyek -->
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
                        <h2 class="font-serif text-lg font-semibold text-[#0F1F42]">New Project</h2>
                        <span class="text-xs text-slate-400">StudySync</span>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-slate-600">Name *</label>
                            <input
                                v-model="form.name"
                                placeholder="Project name"
                                class="w-full rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                            />
                            <p v-if="form.errors.name" class="text-xs text-rose-600">{{ form.errors.name }}</p>
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-slate-600">Due Date</label>
                            <DatePicker
                                v-model="form.due_date"
                                class="w-full rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                            />
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="text-xs font-medium text-slate-600">Description</label>
                        <textarea
                            v-model="form.description"
                            placeholder="What is this project about?"
                            rows="2"
                            class="w-full rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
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
                            Save Project
                        </button>
                    </div>
                </div>
            </Transition>

            <!-- Stats -->
            <div class="grid gap-4 sm:grid-cols-3">
                <div v-reveal="0" class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/5 transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Projects</p>
                    <p class="mt-1.5 font-serif text-3xl font-semibold text-[#0F1F42]">{{ stats.total }}</p>
                </div>
                <div v-reveal="80" class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/5 transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">In Progress</p>
                    <p class="mt-1.5 font-serif text-3xl font-semibold text-[#B88B28]">{{ stats.in_progress }}</p>
                </div>
                <div v-reveal="160" class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/5 transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Completed</p>
                    <p class="mt-1.5 font-serif text-3xl font-semibold text-emerald-700">{{ stats.completed }}</p>
                </div>
            </div>

            <!-- Search & Tabs -->
            <div v-reveal="120" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 items-center gap-2">
                    <div class="relative flex-1">
                        <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="search"
                            placeholder="Search projects..."
                            class="w-full rounded-md border border-slate-200/90 bg-white py-2 pl-9 pr-4 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        />
                    </div>
                    <button
                        type="button"
                        class="rounded-md border border-slate-200/90 bg-white p-2 text-slate-500 transition-colors hover:border-[#D4A843]/60 hover:text-[#0F1F42]"
                    >
                        <SlidersHorizontal class="h-4 w-4" />
                    </button>
                </div>

                <!-- Tabs -->
                <div class="flex w-fit flex-wrap gap-1 rounded-lg border border-slate-200/80 bg-white p-1">
                    <button
                        v-for="tab in tabs"
                        :key="tab.label"
                        type="button"
                        @click="switchTab(tab.value)"
                        class="rounded-md px-3.5 py-1.5 text-sm transition-colors"
                        :class="statusFilter === tab.value
                            ? 'bg-[#0F1F42] font-medium text-[#E0B756]'
                            : 'text-slate-600 hover:bg-[#FBF8F1] hover:text-[#0F1F42]'"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </div>

            <!-- Grid proyek -->
            <div
                v-if="filtered.length === 0"
                class="rounded-xl border border-dashed border-slate-300 bg-white/70 p-10 text-center text-sm text-slate-500"
            >
                No projects found.
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="(p, idx) in filtered"
                    :key="p.id"
                    v-reveal="Math.min(idx * 70, 350)"
                    :href="`/projects/${p.id}`"
                    class="group block space-y-4 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5 transition-all duration-300 hover:-translate-y-1 hover:border-[#D4A843]/60 hover:shadow-lg hover:shadow-[#0F1F42]/5"
                >
                    <!-- Top row -->
                    <div class="flex items-start justify-between">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-105">
                            <FolderKanban class="h-5 w-5" />
                        </div>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="p.status === 'completed'
                                ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20'
                                : p.status === 'archived'
                                    ? 'bg-slate-100 text-slate-600'
                                    : 'bg-[#D4A843]/15 text-[#9C731B] ring-1 ring-[#D4A843]/30'"
                        >
                            {{ p.status === 'active' ? 'In Progress' : p.status.charAt(0).toUpperCase() + p.status.slice(1) }}
                        </span>
                    </div>

                    <!-- Name & description -->
                    <div>
                        <h3 class="font-serif text-lg font-semibold text-[#0F1F42] transition-colors group-hover:text-[#B88B28]">
                            {{ p.name }}
                        </h3>
                        <p v-if="p.description" class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500">
                            {{ p.description }}
                        </p>
                    </div>

                    <!-- Progress -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span>Progress</span>
                            <span class="font-medium text-[#0F1F42]">{{ progress(p) }}%</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full bg-[#D4A843] transition-all duration-500"
                                :style="{ width: progress(p) + '%' }"
                            />
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                        <span class="text-xs text-slate-500">
                            {{ p.done_tasks_count }}/{{ p.tasks_count }} tasks
                        </span>
                        <span
                            class="flex h-7 w-7 items-center justify-center rounded-md bg-[#FBF8F1] text-[#0F1F42] transition-colors group-hover:bg-[#0F1F42] group-hover:text-[#D4A843]"
                        >
                            <ArrowUpRight class="h-4 w-4" />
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