<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import {
    CheckCircle2,
    ChevronRight,
    CircleDot,
    FolderKanban,
    Plus,
    Timer,
} from "lucide-vue-next";
import { computed, onBeforeUnmount, type Directive } from "vue";
import AiIntake from '@/components/AiIntake.vue'

interface ProjectSummary {
    id: number;
    name: string;
    status: string;
    tasks_count: number;
    done_tasks_count: number;
}

interface UpcomingTask {
    id: number;
    title: string;
    project_id: number;
    project_name: string;
    importance: number;
    due_at: string | null;
    priority_level: string;
}

interface ActivityLog {
    action: string;
    description: string | null;
    created_at: string;
}

const props = defineProps<{
    stats: {
        total_projects: number;
        total_tasks: number;
        done_tasks: number;
        focus_minutes: number;
    };
    projects: ProjectSummary[];
    upcomingTasks: UpcomingTask[];
    recentActivity: ActivityLog[];
    intake: any;
}>();

const inProgressTasks = computed(() =>
    props.upcomingTasks.filter((t) => t.priority_level !== "done").slice(0, 3),
);

const urgentTasks = computed(() =>
    props.upcomingTasks
        .filter((t) => ["overdue", "urgent"].includes(t.priority_level))
        .slice(0, 3),
);

function progress(p: ProjectSummary): number {
    return p.tasks_count
        ? Math.round((p.done_tasks_count / p.tasks_count) * 100)
        : 0;
}

function formatDue(value: string | null): string {
    if (!value) return "No deadline";
    const d = new Date(value);
    const now = new Date();
    const diffDays = Math.ceil(
        (d.getTime() - now.getTime()) / (1000 * 60 * 60 * 24),
    );
    if (diffDays < 0) return "Overdue";
    if (diffDays === 0) return "Today";
    if (diffDays === 1) return "Tomorrow";
    return d.toLocaleDateString("id-ID", { day: "numeric", month: "short" });
}

function formatFocus(min: number): string {
    if (min < 60) return `${min} min`;
    return `${Math.floor(min / 60)} h ${min % 60} min`;
}

const levelStyle: Record<string, string> = {
    overdue: "border border-red-200 bg-red-50 text-red-700",
    urgent: "border border-orange-200 bg-orange-50 text-orange-700",
    soon: "border border-amber-200 bg-amber-50 text-amber-800",
    normal: "border border-slate-200 bg-slate-100 text-slate-600",
    done: "border border-emerald-200 bg-emerald-50 text-emerald-700",
};

const levelLabel: Record<string, string> = {
    overdue: "Overdue",
    urgent: "Urgent",
    soon: "Soon",
    normal: "Normal",
    done: "Done",
};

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
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

onBeforeUnmount(() => {
    observer?.disconnect();
});
</script>

<template>
    <Head title="Dashboard — StudySync" />

    <div class="initial-load-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-6xl space-y-6 p-6 sm:p-8">
            <!-- Header -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="mb-1.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#B88B28]">
                        <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                        Ringkasan Studi
                    </div>
                    <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#0F1F42] sm:text-3xl">
                        Hi,
                        {{
                            $page.props.auth?.user?.name?.split(" ")[0] ?? "there"
                        }}! 👋
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Here's what's going on with your workspace today.
                    </p>
                </div>

                <Link
                    href="/projects"
                    class="inline-flex items-center justify-center gap-2 rounded-md bg-[#D4A843] px-4 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                >
                    <Plus class="h-4 w-4" />
                    New Project
                </Link>
            </div>

            <!-- WorkSpace AI -->
            <div v-reveal="0" class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-slate-500">
                            Asisten intake untuk menyusun proyek dan tugas dari catatanmu.
                        </p>
                    </div>
                </div>

                <AiIntake :intake="intake" />
            </div>

            <!-- Stats row -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-reveal="0"
                    class="group rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Total Projects
                        </p>
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28]">
                            <FolderKanban class="h-4 w-4" />
                        </div>
                    </div>
                    <p class="mt-3 font-serif text-3xl font-semibold text-[#0F1F42]">
                        {{ stats.total_projects }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Active workspaces
                    </p>
                </div>

                <div
                    v-reveal="80"
                    class="group rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            In Progress
                        </p>
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#0F1F42]/15 bg-[#0F1F42]/5 text-[#0F1F42]">
                            <CircleDot class="h-4 w-4" />
                        </div>
                    </div>
                    <p class="mt-3 font-serif text-3xl font-semibold text-[#0F1F42]">
                        {{ stats.total_tasks - stats.done_tasks }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Tasks remaining
                    </p>
                </div>

                <div
                    v-reveal="160"
                    class="group rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Completed
                        </p>
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700">
                            <CheckCircle2 class="h-4 w-4" />
                        </div>
                    </div>
                    <p class="mt-3 font-serif text-3xl font-semibold text-emerald-700">
                        {{ stats.done_tasks }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        of {{ stats.total_tasks }} total tasks
                    </p>
                </div>

                <div
                    v-reveal="240"
                    class="group rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Focus Time
                        </p>
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28]">
                            <Timer class="h-4 w-4" />
                        </div>
                    </div>
                    <p class="mt-3 font-serif text-3xl font-semibold text-[#0F1F42]">
                        {{ formatFocus(stats.focus_minutes) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Total time in Focus Mode
                    </p>
                </div>
            </div>

            <!-- Middle row -->
            <div class="grid gap-4 lg:grid-cols-2">
                <!-- Tasks in progress -->
                <div v-reveal="0" class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-serif text-lg font-semibold text-[#0F1F42]">
                            Tasks In Progress
                        </h2>
                        <Link
                            href="/tasks"
                            class="flex items-center gap-1 text-xs font-semibold text-[#B88B28] transition-colors hover:text-[#0F1F42]"
                        >
                            See all <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <p
                        v-if="inProgressTasks.length === 0"
                        class="text-sm text-slate-500"
                    >
                        No tasks in progress. 🎉
                    </p>

                    <div class="space-y-3">
                        <Link
                            v-for="t in inProgressTasks"
                            :key="t.id"
                            :href="`/projects/${t.project_id}`"
                            class="flex items-center justify-between rounded-lg border border-slate-100 bg-[#FBF8F1]/60 p-3.5 transition-all duration-200 hover:border-[#D4A843]/50 hover:bg-[#FBF8F1]"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#0F1F42]">
                                    {{ t.title }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ t.project_name }} · {{ formatDue(t.due_at) }}
                                </p>
                            </div>
                            <span
                                class="ml-3 shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="levelStyle[t.priority_level] ?? levelStyle.normal"
                            >
                                {{ levelLabel[t.priority_level] ?? levelLabel.normal }}
                            </span>
                        </Link>
                    </div>
                </div>

                <!-- Urgent tasks -->
                <div v-reveal="100" class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-serif text-lg font-semibold text-[#0F1F42]">
                            Needs Attention
                        </h2>
                        <Link
                            href="/tasks?status=todo"
                            class="flex items-center gap-1 text-xs font-semibold text-[#B88B28] transition-colors hover:text-[#0F1F42]"
                        >
                            See all <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <p
                        v-if="urgentTasks.length === 0"
                        class="text-sm text-slate-500"
                    >
                        Nothing urgent right now. 🙌
                    </p>

                    <div class="space-y-3">
                        <Link
                            v-for="t in urgentTasks"
                            :key="t.id"
                            :href="`/projects/${t.project_id}`"
                            class="flex items-center justify-between rounded-lg border border-slate-100 bg-[#FBF8F1]/60 p-3.5 transition-all duration-200 hover:border-[#D4A843]/50 hover:bg-[#FBF8F1]"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#0F1F42]">
                                    {{ t.title }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ t.project_name }} · {{ formatDue(t.due_at) }}
                                </p>
                            </div>
                            <span
                                class="ml-3 shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="levelStyle[t.priority_level] ?? levelStyle.normal"
                            >
                                {{ levelLabel[t.priority_level] ?? levelLabel.normal }}
                            </span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Last Projects -->
            <div v-reveal="0" class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-serif text-lg font-semibold text-[#0F1F42]">
                        Last Projects
                    </h2>
                    <Link
                        href="/projects"
                        class="flex items-center gap-1 text-xs font-semibold text-[#B88B28] transition-colors hover:text-[#0F1F42]"
                    >
                        See all <ChevronRight class="h-3.5 w-3.5" />
                    </Link>
                </div>

                <p
                    v-if="projects.length === 0"
                    class="text-sm text-slate-500"
                >
                    No projects yet.
                </p>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        v-for="(p, idx) in projects.slice(0, 6)"
                        :key="p.id"
                        v-reveal="idx * 60"
                        :href="`/projects/${p.id}`"
                        class="group space-y-3 rounded-lg border border-slate-200/80 bg-[#FBF8F1]/40 p-4 transition-all duration-200 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:bg-white hover:shadow-md"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28] transition-transform duration-300 group-hover:scale-105">
                                <FolderKanban class="h-4 w-4" />
                            </div>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="
                                    p.status === 'completed'
                                        ? 'border border-emerald-200 bg-emerald-50 text-emerald-700'
                                        : p.status === 'archived'
                                          ? 'border border-slate-200 bg-slate-100 text-slate-600'
                                          : 'border border-[#D4A843]/40 bg-[#D4A843]/15 text-[#9A721C]'
                                "
                            >
                                {{ p.status }}
                            </span>
                        </div>

                        <div>
                            <p class="font-semibold text-[#0F1F42]">{{ p.name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ p.done_tasks_count }}/{{ p.tasks_count }} tasks done
                            </p>
                        </div>

                        <div class="space-y-1">
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200/80">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="progress(p) === 100 ? 'bg-emerald-600' : 'bg-[#D4A843]'"
                                    :style="{ width: progress(p) + '%' }"
                                />
                            </div>
                            <p class="text-right text-xs font-medium text-slate-500">
                                {{ progress(p) }}%
                            </p>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- Recent Activity -->
            <div v-reveal="0" class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h2 class="mb-4 font-serif text-lg font-semibold text-[#0F1F42]">
                    Recent Activity
                </h2>

                <p
                    v-if="recentActivity.length === 0"
                    class="text-sm text-slate-500"
                >
                    No activity recorded yet.
                </p>

                <ul class="divide-y divide-slate-100">
                    <li
                        v-for="(log, i) in recentActivity"
                        :key="i"
                        class="flex items-center gap-3 py-2.5 text-sm first:pt-0 last:pb-0"
                    >
                        <div class="h-2 w-2 shrink-0 rounded-full bg-[#D4A843]" />
                        <span class="flex-1 text-slate-700">
                            {{ log.description ?? log.action }}
                        </span>
                        <span class="shrink-0 text-xs text-slate-400">
                            {{
                                new Date(log.created_at).toLocaleString("id-ID", {
                                    dateStyle: "short",
                                    timeStyle: "short",
                                })
                            }}
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>