<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    Circle,
    Clock,
    FolderKanban,
    Plus,
    Trash2,
    Target,
    Pencil,
} from "lucide-vue-next";
import { computed, ref } from "vue";
import DatePicker from '@/components/DatePicker.vue';

interface Task {
    id: number;
    title: string;
    status: "todo" | "in_progress" | "done";
    importance: number;
    due_at: string | null;
    stage_id: number | null;
    dependencies: { id: number; title: string; status: string }[];
}

interface Note {
    id: number;
    title: string;
    content: string | null;
    task_id: number | null;
    created_at: string;
}

interface Stage {
    id: number;
    name: string;
    position: number;
}

interface Project {
    id: number;
    name: string;
    description: string | null;
    status: string;
    due_date: string | null;
    tasks: Task[];
    notes: Note[];
    stages: Stage[];
}

interface Group {
    id: number | null;
    name: string;
    tasks: Task[];
}

const props = defineProps<{ project: Project }>();

const activeTab = ref<"tasks" | "notes">("tasks");

const importanceLabel: Record<number, string> = {
    1: "Low",
    2: "Medium",
    3: "High",
};
const importanceStyle: Record<number, string> = {
    1: "bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20",
    2: "bg-[#D4A843]/15 text-[#9C731B] ring-1 ring-[#D4A843]/30",
    3: "bg-rose-50 text-rose-700 ring-1 ring-rose-600/20",
};

const statusIcon: Record<Task["status"], any> = {
    todo: Circle,
    in_progress: Clock,
    done: CheckCircle2,
};

const statusStyle: Record<Task["status"], string> = {
    todo: "text-slate-400 hover:text-[#0F1F42]",
    in_progress: "text-[#B88B28]",
    done: "text-emerald-600",
};

const taskForm = useForm({
    title: "",
    importance: 2,
    due_at: "",
    stage_id: null as number | null,
});

const noteForm = useForm({
    title: "",
    content: "",
    task_id: null as number | null,
});

const totalTasks = computed(() => props.project.tasks.length);
const doneTasks = computed(
    () => props.project.tasks.filter((t) => t.status === "done").length,
);
const progress = computed(() =>
    totalTasks.value
        ? Math.round((doneTasks.value / totalTasks.value) * 100)
        : 0,
);

function addTask() {
    taskForm.post(`/projects/${props.project.id}/tasks`, {
        preserveScroll: true,
        onSuccess: () => taskForm.reset(),
    });
}

function setStatus(task: Task, status: Task["status"]) {
    router.patch(`/tasks/${task.id}`, { status }, { preserveScroll: true });
}

function removeTask(task: Task) {
    if (confirm(`Delete task "${task.title}"?`)) {
        router.delete(`/tasks/${task.id}`, { preserveScroll: true });
    }
}

function addNote() {
    noteForm.post(`/projects/${props.project.id}/notes`, {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}

function removeNote(note: Note) {
    if (confirm(`Delete note "${note.title}"?`)) {
        router.delete(`/notes/${note.id}`, { preserveScroll: true });
    }
}

function removeProject() {
    if (confirm(`Delete project "${props.project.name}" and all its data?`)) {
        router.delete(`/projects/${props.project.id}`);
    }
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
    return d.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}

function taskTitle(taskId: number | null): string | null {
    return props.project.tasks.find((t) => t.id === taskId)?.title ?? null;
}

const stages = computed(() => props.project.stages ?? []);

const groups = computed<Group[]>(() => {
    if (stages.value.length === 0) {
        return [{ id: null, name: "", tasks: props.project.tasks }];
    }

    const result: Group[] = stages.value.map((s) => ({
        id: s.id,
        name: s.name,
        tasks: props.project.tasks.filter((t) => t.stage_id === s.id),
    }));

    const unassigned = props.project.tasks.filter(
        (t) => !t.stage_id || !stages.value.some((s) => s.id === t.stage_id),
    );

    if (unassigned.length) {
        result.push({ id: null, name: "No stage", tasks: unassigned });
    }

    return result;
});

const stageForm = useForm({ name: "" });

function addStage() {
    if (!stageForm.name.trim()) return;
    stageForm.post(`/projects/${props.project.id}/stages`, {
        preserveScroll: true,
        onSuccess: () => stageForm.reset(),
    });
}

function renameStage(g: Group) {
    const name = window.prompt("Stage name", g.name);
    if (name && name.trim() && name !== g.name) {
        router.patch(
            `/stages/${g.id}`,
            { name: name.trim() },
            { preserveScroll: true },
        );
    }
}

function removeStage(g: Group) {
    if (
        confirm(
            `Delete stage "${g.name}"? Its tasks will be kept without a stage.`,
        )
    ) {
        router.delete(`/stages/${g.id}`, { preserveScroll: true });
    }
}

function moveTask(task: Task, value: string) {
    router.patch(
        `/tasks/${task.id}`,
        { stage_id: value === "" ? null : Number(value) },
        { preserveScroll: true },
    );
}

function doneCount(g: Group): number {
    return g.tasks.filter((t) => t.status === "done").length;
}

function isBlocked(t: Task): boolean {
    return (t.dependencies ?? []).some((d) => d.status !== "done");
}

function waitingFor(t: Task): string {
    return (t.dependencies ?? [])
        .filter((d) => d.status !== "done")
        .map((d) => d.title)
        .join(", ");
}

function toggleDependency(task: Task, otherId: number, event: Event) {
    const el = event.target as HTMLInputElement;
    const has = (task.dependencies ?? []).some((d) => d.id === otherId);

    const onError = (errors: Record<string, string>) => {
        el.checked = has;
        alert(errors.depends_on_task_id ?? "Failed to update dependency.");
    };

    if (has) {
        router.delete(`/tasks/${task.id}/dependencies/${otherId}`, {
            preserveScroll: true,
            onError,
        });
    } else {
        router.post(
            `/tasks/${task.id}/dependencies`,
            { depends_on_task_id: otherId },
            {
                preserveScroll: true,
                onError,
            },
        );
    }
}
</script>

<template>
    <Head :title="`${project.name} — StudySync`" />

    <div class="min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-5xl space-y-6 p-6">
            <!-- Back + actions -->
            <div class="flex items-center justify-between">
                <Link
                    href="/projects"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-[#0F1F42]"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Back to Projects
                </Link>
                <button
                    type="button"
                    @click="removeProject"
                    class="inline-flex items-center gap-1.5 rounded-md border border-rose-200 bg-white px-3 py-1.5 text-xs font-medium text-rose-600 transition-colors hover:bg-rose-50"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                    Delete Project
                </button>
            </div>

            <!-- Project header -->
            <div
                class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm shadow-slate-900/5"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28]"
                        >
                            <FolderKanban class="h-6 w-6" />
                        </div>
                        <div>
                            <div
                                class="mb-1 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#B88B28]"
                            >
                                <span class="h-[1px] w-4 bg-[#B88B28]"></span>
                                Detail Project
                            </div>
                            <h1
                                class="font-serif text-2xl font-semibold text-[#0F1F42]"
                            >
                                {{ project.name }}
                            </h1>
                            <p
                                v-if="project.description"
                                class="mt-0.5 text-sm text-slate-600"
                            >
                                {{ project.description }}
                            </p>
                        </div>
                    </div>
                    <span
                        class="shrink-0 rounded-full px-3 py-1 text-xs font-medium"
                        :class="
                            project.status === 'completed'
                                ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20'
                                : project.status === 'archived'
                                  ? 'bg-slate-100 text-slate-600'
                                  : 'bg-[#D4A843]/15 text-[#9C731B] ring-1 ring-[#D4A843]/30'
                        "
                    >
                        {{
                            project.status === "active"
                                ? "In Progress"
                                : project.status.charAt(0).toUpperCase() +
                                  project.status.slice(1)
                        }}
                    </span>
                </div>

                <!-- Progress -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Progress</span>
                        <span class="font-medium text-[#0F1F42]">
                            {{ doneTasks }}/{{ totalTasks }} tasks ({{ progress }}%)
                        </span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full bg-[#D4A843] transition-all duration-500"
                            :style="{ width: progress + '%' }"
                        />
                    </div>
                </div>

                <!-- Meta -->
                <div class="flex items-center gap-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                    <div class="flex items-center gap-1.5">
                        <CalendarDays class="h-3.5 w-3.5 text-[#B88B28]" />
                        <span>Due: {{ formatDue(project.due_date) }}</span>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex w-fit gap-1 rounded-lg border border-slate-200/80 bg-white p-1">
                <button
                    type="button"
                    @click="activeTab = 'tasks'"
                    class="rounded-md px-4 py-1.5 text-sm transition-colors"
                    :class="
                        activeTab === 'tasks'
                            ? 'bg-[#0F1F42] font-medium text-[#E0B756]'
                            : 'text-slate-600 hover:bg-[#FBF8F1] hover:text-[#0F1F42]'
                    "
                >
                    Tasks ({{ totalTasks }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'notes'"
                    class="rounded-md px-4 py-1.5 text-sm transition-colors"
                    :class="
                        activeTab === 'notes'
                            ? 'bg-[#0F1F42] font-medium text-[#E0B756]'
                            : 'text-slate-600 hover:bg-[#FBF8F1] hover:text-[#0F1F42]'
                    "
                >
                    Notes ({{ project.notes.length }})
                </button>
            </div>

            <!-- Tasks tab -->
            <div v-if="activeTab === 'tasks'" class="space-y-3">
                <!-- Add task form -->
                <div
                    class="space-y-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/5"
                >
                    <h2 class="font-serif text-base font-semibold text-[#0F1F42]">
                        Add Task
                    </h2>
                    <div class="flex flex-wrap gap-3">
                        <input
                            v-model="taskForm.title"
                            placeholder="Task title"
                            class="min-w-48 flex-1 rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                            @keydown.enter="addTask"
                        />
                        <select
                            v-model.number="taskForm.importance"
                            class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-[#111D35] focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        >
                            <option :value="1">Low</option>
                            <option :value="2">Medium</option>
                            <option :value="3">High</option>
                        </select>
                        <DatePicker
                            v-model="taskForm.due_at"
                            with-time
                            class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-[#111D35] focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        />
                        <select
                            v-if="stages.length"
                            v-model="taskForm.stage_id"
                            class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-[#111D35] focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        >
                            <option :value="null">No stage</option>
                            <option v-for="s in stages" :key="s.id" :value="s.id">
                                {{ s.name }}
                            </option>
                        </select>
                        <button
                            type="button"
                            @click="addTask"
                            :disabled="taskForm.processing"
                            class="inline-flex items-center gap-2 rounded-md bg-[#D4A843] px-4 py-2 text-sm font-semibold text-[#0F1F42] transition-colors hover:bg-[#E0B756] disabled:opacity-50"
                        >
                            <Plus class="h-4 w-4" />
                            Add
                        </button>
                    </div>
                    <p v-if="taskForm.errors.title" class="text-xs text-rose-600">
                        {{ taskForm.errors.title }}
                    </p>
                </div>

                <!-- Task list, dikelompokkan per tahapan -->
                <p
                    v-if="project.tasks.length === 0 && stages.length === 0"
                    class="rounded-xl border border-dashed border-slate-300 bg-white/70 p-6 text-center text-sm text-slate-500"
                >
                    No tasks yet. Add one above.
                </p>

                <div v-for="g in groups" :key="g.id ?? 'none'" class="space-y-2">
                    <div v-if="stages.length" class="space-y-1.5 pt-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <h3 class="font-serif text-base font-semibold text-[#0F1F42]">
                                    {{ g.name }}
                                </h3>
                                <span class="text-xs text-slate-500">
                                    {{ doneCount(g) }}/{{ g.tasks.length }} done
                                </span>
                            </div>
                            <div v-if="g.id" class="flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="renameStage(g)"
                                    class="rounded p-1.5 text-slate-500 transition-colors hover:bg-white hover:text-[#0F1F42]"
                                    title="Rename stage"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    @click="removeStage(g)"
                                    class="rounded p-1.5 text-slate-500 transition-colors hover:bg-rose-50 hover:text-rose-600"
                                    title="Delete stage"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                        <div class="h-1 w-full overflow-hidden rounded-full bg-slate-200/80">
                            <div
                                class="h-full rounded-full bg-[#D4A843] transition-all"
                                :style="{
                                    width:
                                        (g.tasks.length
                                            ? (doneCount(g) / g.tasks.length) * 100
                                            : 0) + '%',
                                }"
                            />
                        </div>
                        <p
                            v-if="g.tasks.length === 0"
                            class="text-xs text-slate-500"
                        >
                            No tasks in this stage yet.
                        </p>
                    </div>

                    <div
                        v-for="t in g.tasks"
                        :key="t.id"
                        class="rounded-xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/5 transition-colors hover:border-[#D4A843]/50"
                    >
                        <div class="flex flex-wrap items-center gap-3 p-4 sm:flex-nowrap">
                            <button
                                type="button"
                                @click="
                                    setStatus(
                                        t,
                                        t.status === 'done'
                                            ? 'todo'
                                            : t.status === 'todo'
                                              ? 'in_progress'
                                              : 'done',
                                    )
                                "
                                :disabled="isBlocked(t)"
                                class="shrink-0 transition-colors disabled:cursor-not-allowed disabled:opacity-40"
                                :class="statusStyle[t.status]"
                                :title="
                                    isBlocked(t)
                                        ? `Waiting for: ${waitingFor(t)}`
                                        : ''
                                "
                            >
                                <component
                                    :is="statusIcon[t.status]"
                                    class="h-5 w-5"
                                />
                            </button>

                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate text-sm font-medium text-[#0F1F42]"
                                    :class="{
                                        'text-slate-400 line-through':
                                            t.status === 'done',
                                    }"
                                >
                                    {{ t.title }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ formatDue(t.due_at) }}
                                    <span v-if="isBlocked(t)">
                                        · Waiting for: {{ waitingFor(t) }}</span
                                    >
                                </p>
                            </div>

                            <span
                                v-if="isBlocked(t)"
                                class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600"
                            >
                                Blocked
                            </span>

                            <span
                                class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="importanceStyle[t.importance]"
                            >
                                {{ importanceLabel[t.importance] }}
                            </span>

                            <select
                                v-if="stages.length"
                                :value="t.stage_id ?? ''"
                                @change="
                                    moveTask(
                                        t,
                                        ($event.target as HTMLSelectElement).value,
                                    )
                                "
                                class="shrink-0 rounded-md border border-slate-200 bg-white px-2 py-1 text-xs text-[#111D35] focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                                title="Move to stage"
                            >
                                <option value="">No stage</option>
                                <option
                                    v-for="s in stages"
                                    :key="s.id"
                                    :value="s.id"
                                >
                                    {{ s.name }}
                                </option>
                            </select>

                            <select
                                :value="t.status"
                                :disabled="isBlocked(t)"
                                @change="
                                    setStatus(
                                        t,
                                        ($event.target as HTMLSelectElement)
                                            .value as Task['status'],
                                    )
                                "
                                class="shrink-0 rounded-md border border-slate-200 bg-white px-2 py-1 text-xs text-[#111D35] focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="todo">To do</option>
                                <option value="in_progress">In Progress</option>
                                <option value="done">Done</option>
                            </select>

                            <Link
                                v-if="t.status !== 'done' && !isBlocked(t)"
                                :href="`/focus/${t.id}`"
                                class="shrink-0 text-slate-400 transition-colors hover:text-[#B88B28]"
                                title="Focus on this task"
                            >
                                <Target class="h-4 w-4" />
                            </Link>

                            <button
                                type="button"
                                @click="removeTask(t)"
                                class="shrink-0 text-slate-400 transition-colors hover:text-rose-600"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>

                        <details
                            v-if="project.tasks.length > 1"
                            class="border-t border-slate-100 px-4 py-2 text-xs"
                        >
                            <summary class="cursor-pointer text-slate-500 hover:text-[#0F1F42]">
                                Depends on ({{ t.dependencies?.length ?? 0 }})
                            </summary>
                            <div class="mt-2 space-y-1.5">
                                <label
                                    v-for="o in project.tasks.filter(
                                        (x) => x.id !== t.id,
                                    )"
                                    :key="o.id"
                                    class="flex items-center gap-2 text-slate-700"
                                >
                                    <input
                                        type="checkbox"
                                        class="rounded border-slate-300 text-[#0F1F42] focus:ring-[#D4A843]"
                                        :checked="
                                            (t.dependencies ?? []).some(
                                                (d) => d.id === o.id,
                                            )
                                        "
                                        @change="toggleDependency(t, o.id, $event)"
                                    />
                                    <span
                                        :class="{
                                            'text-slate-400 line-through':
                                                o.status === 'done',
                                        }"
                                        >{{ o.title }}</span
                                    >
                                </label>
                            </div>
                        </details>
                    </div>
                </div>

                <!-- Tambah tahapan -->
                <div class="flex gap-2 pt-2">
                    <input
                        v-model="stageForm.name"
                        placeholder="New stage name (e.g. Design, Testing)"
                        class="flex-1 rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        @keydown.enter="addStage"
                    />
                    <button
                        type="button"
                        @click="addStage"
                        class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-[#0F1F42] transition-colors hover:border-[#D4A843]/60 hover:bg-[#FBF8F1]"
                    >
                        <Plus class="h-4 w-4 text-[#B88B28]" />
                        Add stage
                    </button>
                </div>
            </div>

            <!-- Notes tab -->
            <div v-if="activeTab === 'notes'" class="space-y-3">
                <!-- Add note form -->
                <div
                    class="space-y-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/5"
                >
                    <h2 class="font-serif text-base font-semibold text-[#0F1F42]">
                        Add Note
                    </h2>
                    <input
                        v-model="noteForm.title"
                        placeholder="Note title"
                        class="w-full rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                    />
                    <textarea
                        v-model="noteForm.content"
                        placeholder="Note content (optional)"
                        rows="3"
                        class="w-full rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                    />
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <select
                            v-model="noteForm.task_id"
                            class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-[#111D35] focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        >
                            <option :value="null">Not linked to a task</option>
                            <option
                                v-for="t in project.tasks"
                                :key="t.id"
                                :value="t.id"
                            >
                                {{ t.title }}
                            </option>
                        </select>
                        <button
                            type="button"
                            @click="addNote"
                            :disabled="noteForm.processing"
                            class="inline-flex items-center gap-2 rounded-md bg-[#D4A843] px-4 py-2 text-sm font-semibold text-[#0F1F42] transition-colors hover:bg-[#E0B756] disabled:opacity-50"
                        >
                            <Plus class="h-4 w-4" />
                            Add Note
                        </button>
                    </div>
                </div>

                <!-- Note list -->
                <p
                    v-if="project.notes.length === 0"
                    class="rounded-xl border border-dashed border-slate-300 bg-white/70 p-6 text-center text-sm text-slate-500"
                >
                    No notes yet.
                </p>

                <div
                    v-for="n in project.notes"
                    :key="n.id"
                    class="space-y-2 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/5 transition-colors hover:border-[#D4A843]/50"
                >
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-serif text-base font-semibold text-[#0F1F42]">
                            {{ n.title }}
                        </h3>
                        <button
                            type="button"
                            @click="removeNote(n)"
                            class="shrink-0 text-slate-400 transition-colors hover:text-rose-600"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                    <p
                        v-if="n.content"
                        class="whitespace-pre-line text-sm text-slate-600"
                    >
                        {{ n.content }}
                    </p>
                    <p
                        v-if="taskTitle(n.task_id)"
                        class="text-xs font-medium text-[#B88B28]"
                    >
                        Linked to: {{ taskTitle(n.task_id) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>