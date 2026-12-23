<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    CalendarDays,
    Check,
    ChevronDown,
    FolderKanban,
    Plus,
    Rocket,
    Sparkles,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

interface PlanTask {
    key: string;
    title: string;
    importance: number;
    due_date: string;
    depends_on: string[];
}

interface PlanStage {
    name: string;
    tasks: PlanTask[];
}

interface Plan {
    project: { name: string; description: string };
    stages: PlanStage[];
}

interface WorkItem {
    id: number;
    title: string;
    brief: string | null;
    deadline: string | null;
    status: 'draft' | 'planned' | 'converted';
    project_id: number | null;
    plan: any | null;
}

const props = defineProps<{ item: WorkItem }>();

// ---------- Detail pekerjaan ----------
const form = useForm({
    title: props.item.title,
    brief: props.item.brief ?? '',
    deadline: props.item.deadline ? props.item.deadline.slice(0, 10) : '',
});

function save() {
    form.patch(`/inbox/${props.item.id}`, { preserveScroll: true });
}

function destroy() {
    if (confirm(`Delete "${props.item.title}" from the inbox?`)) {
        router.delete(`/inbox/${props.item.id}`);
    }
}

// ---------- Plan editor ----------
function initialPlan(): Plan {
    const p = props.item.plan;

    if (p) {
        return {
            project: {
                name: p.project?.name ?? props.item.title,
                description: p.project?.description ?? '',
            },
            stages: (p.stages ?? []).map((s: any) => ({
                name: s.name,
                tasks: (s.tasks ?? []).map((t: any) => ({
                    key: t.key,
                    title: t.title,
                    importance: t.importance,
                    due_date: t.due_date ?? '',
                    depends_on: [...(t.depends_on ?? [])],
                })),
            })),
        };
    }

    return {
        project: {
            name: props.item.title,
            description: (props.item.brief ?? '').slice(0, 2000),
        },
        stages: [],
    };
}

const planForm = useForm({ plan: initialPlan() });

const planErrors = computed(() => Object.values(planForm.errors));

const canGenerate = computed(() => props.item.status === 'planned' && !planForm.isDirty);

const allTasks = computed(() =>
    planForm.plan.stages.flatMap((s) =>
        s.tasks.map((t) => ({
            key: t.key,
            label: `${s.name || 'Stage'} · ${t.title || 'Untitled task'}`,
        })),
    ),
);

function otherTasks(task: PlanTask) {
    return allTasks.value.filter((o) => o.key !== task.key);
}

const newKey = () => 't' + Math.random().toString(36).slice(2, 8);

function addStage(name = '') {
    planForm.plan.stages.push({ name, tasks: [] });
}

function addDefaultStages() {
    ['Planning', 'Execution', 'Review'].forEach((n) => addStage(n));
}

function cleanDeps(keys: string[]) {
    for (const s of planForm.plan.stages) {
        for (const t of s.tasks) {
            t.depends_on = t.depends_on.filter((k) => !keys.includes(k));
        }
    }
}

function removeStage(i: number) {
    const removedKeys = planForm.plan.stages[i].tasks.map((t) => t.key);
    planForm.plan.stages.splice(i, 1);
    cleanDeps(removedKeys);
}

function addTask(stage: PlanStage) {
    stage.tasks.push({ key: newKey(), title: '', importance: 2, due_date: '', depends_on: [] });
}

function removeTask(stage: PlanStage, i: number) {
    const [removed] = stage.tasks.splice(i, 1);
    cleanDeps([removed.key]);
}

function move<T>(arr: T[], i: number, dir: -1 | 1) {
    const j = i + dir;
    if (j < 0 || j >= arr.length) return;
    [arr[i], arr[j]] = [arr[j], arr[i]];
}

function toggleDep(task: PlanTask, key: string) {
    const i = task.depends_on.indexOf(key);
    if (i === -1) {
        task.depends_on.push(key);
    } else {
        task.depends_on.splice(i, 1);
    }
}

// ---------- Custom Importance Dropdown ----------
const importanceOptions = [
    { value: 1, label: 'Low' },
    { value: 2, label: 'Medium' },
    { value: 3, label: 'High' },
];

const openImportanceKey = ref<string | null>(null);
const pageRootRef = ref<HTMLElement | null>(null);

function importanceLabel(value: number): string {
    return importanceOptions.find((o) => o.value === value)?.label ?? 'Medium';
}

function toggleImportance(key: string) {
    openDatePicker.value = null;
    openImportanceKey.value = openImportanceKey.value === key ? null : key;
}

function selectImportance(task: PlanTask, value: number) {
    task.importance = value;
    openImportanceKey.value = null;
}

// ---------- Custom DatePicker ----------
type DatePickerTarget = { kind: 'deadline' } | { kind: 'task'; key: string };

const openDatePicker = ref<DatePickerTarget | null>(null);
const calendarCursor = ref(new Date());

const monthNames = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const dayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

function toIsoDate(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function parseIsoDate(value: string): Date | null {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return null;
    const [y, m, d] = value.split('-').map(Number);
    const parsed = new Date(y, m - 1, d);
    return Number.isNaN(parsed.getTime()) ? null : parsed;
}

function formatDisplayDate(value: string): string {
    const parsed = parseIsoDate(value);
    if (!parsed) return 'Pilih tanggal';
    return parsed.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function isPickerOpen(target: DatePickerTarget): boolean {
    if (!openDatePicker.value) return false;
    if (target.kind === 'deadline') return openDatePicker.value.kind === 'deadline';
    return openDatePicker.value.kind === 'task' && openDatePicker.value.key === target.key;
}

function toggleDatePicker(target: DatePickerTarget, currentValue: string) {
    if (isPickerOpen(target)) {
        openDatePicker.value = null;
        return;
    }
    openImportanceKey.value = null;
    openDatePicker.value = target;
    const base = parseIsoDate(currentValue) ?? new Date();
    calendarCursor.value = new Date(base.getFullYear(), base.getMonth(), 1);
}

function shiftMonth(delta: number) {
    calendarCursor.value = new Date(
        calendarCursor.value.getFullYear(),
        calendarCursor.value.getMonth() + delta,
        1,
    );
}

const calendarDays = computed(() => {
    const year = calendarCursor.value.getFullYear();
    const month = calendarCursor.value.getMonth();
    const firstDay = new Date(year, month, 1);
    const startOffset = (firstDay.getDay() + 6) % 7;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const todayIso = toIsoDate(new Date());

    const cells: Array<{ iso: string; day: number; inMonth: boolean; isToday: boolean }> = [];

    for (let i = startOffset; i > 0; i--) {
        const d = new Date(year, month, 1 - i);
        cells.push({ iso: toIsoDate(d), day: d.getDate(), inMonth: false, isToday: toIsoDate(d) === todayIso });
    }
    for (let day = 1; day <= daysInMonth; day++) {
        const d = new Date(year, month, day);
        const iso = toIsoDate(d);
        cells.push({ iso, day, inMonth: true, isToday: iso === todayIso });
    }
    while (cells.length % 7 !== 0) {
        const nextIdx = cells.length - (startOffset + daysInMonth) + 1;
        const d = new Date(year, month + 1, nextIdx);
        cells.push({ iso: toIsoDate(d), day: d.getDate(), inMonth: false, isToday: toIsoDate(d) === todayIso });
    }

    return cells;
});

function setPickerValue(iso: string) {
    if (!openDatePicker.value) return;
    if (openDatePicker.value.kind === 'deadline') {
        form.deadline = iso;
    } else {
        const targetKey = openDatePicker.value.key;
        for (const stage of planForm.plan.stages) {
            const task = stage.tasks.find((t) => t.key === targetKey);
            if (task) {
                task.due_date = iso;
                break;
            }
        }
    }
    openDatePicker.value = null;
}

function pickToday() {
    setPickerValue(toIsoDate(new Date()));
}

function clearPickerDate() {
    setPickerValue('');
}

function handleOutsideClick(e: MouseEvent) {
    if (!openImportanceKey.value && !openDatePicker.value) return;
    if (pageRootRef.value && !pageRootRef.value.contains(e.target as Node)) {
        openImportanceKey.value = null;
        openDatePicker.value = null;
    }
}

function handleKeydown(e: KeyboardEvent) {
    if (e.key === 'Escape') {
        openImportanceKey.value = null;
        openDatePicker.value = null;
    }
}

onMounted(() => {
    document.addEventListener('click', handleOutsideClick);
    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleOutsideClick);
    document.removeEventListener('keydown', handleKeydown);
});

function savePlan() {
    planForm.put(`/inbox/${props.item.id}/plan`, { preserveScroll: true });
}

function generate() {
    if (confirm('Create the project with all stages and tasks from this plan?')) {
        router.post(`/inbox/${props.item.id}/generate`);
    }
}

const aiLoading = ref(false);
const aiError = ref('');

function generateWithAi() {
    if ((props.item.plan || planForm.isDirty) && !confirm('This replaces the current plan with a new AI draft. Continue?')) {
        return;
    }

    aiLoading.value = true;
    aiError.value = '';

    router.post(`/inbox/${props.item.id}/ai-plan`, {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            planForm.plan = initialPlan();
            planForm.defaults();
            planForm.clearErrors();
        },
        onError: (errors: Record<string, string>) => {
            aiError.value = errors.plan ?? 'Failed to generate a plan.';
        },
        onFinish: () => {
            aiLoading.value = false;
        },
    });
}
</script>

<template>
    <Head :title="`${item.title} — StudySync`" />

    <div ref="pageRootRef" class="initial-load-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-4xl space-y-6 p-6 sm:p-8">
            <!-- Top bar -->
            <div class="flex items-center justify-between gap-4">
                <Link
                    href="/inbox"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-[#0F1F42]"
                >
                    <ArrowLeft class="h-4 w-4 text-[#B88B28]" />
                    Back to Inbox
                </Link>
                <button
                    type="button"
                    @click="destroy"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-medium text-red-700 transition-colors hover:bg-red-50"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                    Delete
                </button>
            </div>

            <!-- Sudah dijadikan project -->
            <div
                v-if="item.status === 'converted' && item.project_id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4"
            >
                <div class="flex items-center gap-2 text-sm font-medium text-emerald-800">
                    <FolderKanban class="h-4 w-4 text-emerald-700" />
                    This work has been turned into a project.
                </div>
                <Link
                    :href="`/projects/${item.project_id}`"
                    class="rounded-md bg-[#D4A843] px-3.5 py-1.5 text-xs font-semibold text-[#0F1F42] transition-colors hover:bg-[#E0B756]"
                >
                    Open project
                </Link>
            </div>

            <!-- Detail pekerjaan -->
            <div class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#B88B28]">
                    <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                    Detail Inbox
                </div>

                <input
                    v-model="form.title"
                    class="w-full bg-transparent font-serif text-2xl font-semibold text-[#0F1F42] placeholder:text-slate-400 focus:outline-none sm:text-3xl"
                    placeholder="Title"
                />
                <p v-if="form.errors.title" class="text-xs text-red-600">{{ form.errors.title }}</p>

                <div class="border-t border-slate-100" />

                <div class="space-y-1.5">
                    <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Brief / instructions
                    </label>
                    <textarea
                        v-model="form.brief"
                        rows="6"
                        class="w-full resize-none rounded-lg border border-slate-200 bg-[#FBF8F1]/50 p-3.5 text-sm leading-relaxed text-[#0F1F42] placeholder:text-slate-400 transition-colors focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        placeholder="Describe the goal, requirements, constraints, and references."
                    />
                </div>

                <div class="flex flex-wrap items-end justify-between gap-3 pt-1">
                    <!-- Custom Deadline DatePicker -->
                    <div class="relative space-y-1.5">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Deadline
                        </label>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="toggleDatePicker({ kind: 'deadline' }, form.deadline)"
                                class="flex !h-11 min-w-44 items-center justify-between gap-3 rounded-lg border bg-white px-3.5 text-sm transition-all"
                                :class="
                                    isPickerOpen({ kind: 'deadline' })
                                        ? 'border-[#D4A843] ring-2 ring-[#D4A843]/30'
                                        : 'border-slate-300 hover:border-[#D4A843]/70'
                                "
                            >
                                <span class="flex items-center gap-2">
                                    <CalendarDays class="h-4 w-4 text-[#B88B28]" />
                                    <span :class="form.deadline ? 'font-medium text-[#0F1F42]' : 'text-slate-400'">
                                        {{ formatDisplayDate(form.deadline) }}
                                    </span>
                                </span>
                            </button>
                            <button
                                v-if="form.deadline"
                                type="button"
                                @click="form.deadline = ''"
                                class="flex !h-11 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition-colors hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                title="Clear deadline"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <div
                            v-if="isPickerOpen({ kind: 'deadline' })"
                            class="absolute left-0 top-[calc(100%+6px)] z-40 w-72 rounded-xl border border-slate-200 bg-white p-3.5 shadow-xl shadow-[#0F1F42]/10"
                        >
                            <div class="mb-3 flex items-center justify-between">
                                <button type="button" @click="shiftMonth(-1)" class="rounded-lg px-2 py-1 text-xs font-semibold text-[#0F1F42] hover:bg-[#FBF8F1]">‹</button>
                                <span class="font-serif text-sm font-semibold text-[#0F1F42]">
                                    {{ monthNames[calendarCursor.getMonth()] }} {{ calendarCursor.getFullYear() }}
                                </span>
                                <button type="button" @click="shiftMonth(1)" class="rounded-lg px-2 py-1 text-xs font-semibold text-[#0F1F42] hover:bg-[#FBF8F1]">›</button>
                            </div>

                            <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-slate-400">
                                <span v-for="d in dayLabels" :key="d">{{ d }}</span>
                            </div>

                            <div class="mt-1.5 grid grid-cols-7 gap-1">
                                <button
                                    v-for="cell in calendarDays"
                                    :key="cell.iso"
                                    type="button"
                                    @click="setPickerValue(cell.iso)"
                                    class="flex h-8 w-full items-center justify-center rounded-lg text-xs transition-colors"
                                    :class="[
                                        form.deadline === cell.iso
                                            ? 'bg-[#0F1F42] font-semibold text-[#D4A843]'
                                            : cell.inMonth
                                              ? 'text-[#0F1F42] hover:bg-[#FBF8F1]'
                                              : 'text-slate-300 hover:bg-[#FBF8F1]/60',
                                        cell.isToday && form.deadline !== cell.iso ? 'ring-1 ring-[#D4A843]' : '',
                                    ]"
                                >
                                    {{ cell.day }}
                                </button>
                            </div>

                            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs">
                                <button type="button" @click="clearPickerDate" class="font-medium text-slate-500 hover:text-red-600">Clear</button>
                                <button type="button" @click="pickToday" class="font-semibold text-[#B88B28] hover:text-[#0F1F42]">Today</button>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="save"
                        :disabled="form.processing || !form.isDirty"
                        class="!h-11 rounded-md bg-[#D4A843] px-5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : 'Save Changes' }}
                    </button>
                </div>
            </div>

            <!-- Plan editor -->
            <div v-if="item.status !== 'converted'" class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-serif text-xl font-semibold text-[#0F1F42]">
                            Project plan
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Break this work into stages and tasks yourself, or let AI draft it from your brief.
                            Nothing is created until you review the plan and click "Create project".
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="generateWithAi"
                        :disabled="aiLoading"
                        class="inline-flex items-center gap-2 rounded-lg border border-[#D4A843]/60 bg-[#D4A843]/15 px-4 py-2.5 text-sm font-semibold text-[#0F1F42] transition-colors hover:bg-[#D4A843]/25 disabled:opacity-60"
                    >
                        <Sparkles class="h-4 w-4 text-[#B88B28]" :class="{ 'animate-pulse': aiLoading }" />
                        {{ aiLoading ? 'Generating...' : 'Generate with AI' }}
                    </button>
                </div>

                <p class="text-xs text-slate-500">
                    The title, brief, and deadline are sent to the AI provider to draft the plan.
                </p>

                <div
                    v-if="aiError"
                    class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                >
                    {{ aiError }}
                </div>

                <div class="space-y-3 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Project name *
                        </label>
                        <input
                            v-model="planForm.plan.project.name"
                            class="!h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-[#0F1F42] transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Project description
                        </label>
                        <textarea
                            v-model="planForm.plan.project.description"
                            rows="2"
                            class="w-full rounded-lg border border-slate-300 bg-white p-3.5 text-sm text-[#0F1F42] transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        />
                    </div>
                </div>

                <div
                    v-if="planForm.plan.stages.length === 0"
                    class="space-y-3 rounded-xl border border-dashed border-slate-300 bg-white/70 p-6 text-center"
                >
                    <p class="text-sm text-slate-500">No stages yet.</p>
                    <div class="flex justify-center gap-2">
                        <button
                            type="button"
                            @click="addDefaultStages"
                            class="rounded-md bg-[#D4A843] px-4 py-2 text-sm font-semibold text-[#0F1F42] transition-colors hover:bg-[#E0B756]"
                        >
                            Use default stages
                        </button>
                        <button
                            type="button"
                            @click="addStage()"
                            class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50"
                        >
                            Add empty stage
                        </button>
                    </div>
                </div>

                <!-- Stages -->
                <div
                    v-for="(stage, si) in planForm.plan.stages"
                    :key="si"
                    class="space-y-3 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center gap-2">
                        <span class="shrink-0 rounded-md bg-[#0F1F42] px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-[#D4A843]">
                            Stage {{ si + 1 }}
                        </span>
                        <input
                            v-model="stage.name"
                            placeholder="Stage name"
                            class="h-10 flex-1 rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-[#0F1F42] transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        />
                        <button
                            type="button"
                            @click="move(planForm.plan.stages, si, -1)"
                            class="rounded-lg p-2 text-slate-500 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
                            title="Move up"
                        >
                            <ArrowUp class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            @click="move(planForm.plan.stages, si, 1)"
                            class="rounded-lg p-2 text-slate-500 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
                            title="Move down"
                        >
                            <ArrowDown class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            @click="removeStage(si)"
                            class="rounded-lg p-2 text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
                            title="Delete stage"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>

                    <!-- Tasks -->
                    <div
                        v-for="(t, ti) in stage.tasks"
                        :key="t.key"
                        class="space-y-2.5 rounded-lg border border-slate-200/80 bg-[#FBF8F1]/60 p-3.5"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <input
                                v-model="t.title"
                                placeholder="Task title"
                                class="h-10 min-w-48 flex-1 rounded-lg border border-slate-300 bg-white px-3 text-sm text-[#0F1F42] transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                            />

                            <!-- Custom Importance Dropdown -->
                            <div class="relative">
                                <button
                                    type="button"
                                    @click="toggleImportance(t.key)"
                                    class="flex h-10 min-w-28 items-center justify-between gap-2 rounded-lg border bg-white px-3 text-sm font-medium text-[#0F1F42] transition-all"
                                    :class="
                                        openImportanceKey === t.key
                                            ? 'border-[#D4A843] ring-2 ring-[#D4A843]/30'
                                            : 'border-slate-300 hover:border-[#D4A843]/70'
                                    "
                                >
                                    <span>{{ importanceLabel(t.importance) }}</span>
                                    <ChevronDown
                                        class="h-3.5 w-3.5 text-[#B88B28] transition-transform duration-200"
                                        :class="{ 'rotate-180': openImportanceKey === t.key }"
                                    />
                                </button>

                                <div
                                    v-if="openImportanceKey === t.key"
                                    class="absolute right-0 top-[calc(100%+6px)] z-30 w-36 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-[#0F1F42]/10"
                                >
                                    <button
                                        v-for="opt in importanceOptions"
                                        :key="opt.value"
                                        type="button"
                                        @click="selectImportance(t, opt.value)"
                                        class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-left text-sm transition-colors"
                                        :class="
                                            t.importance === opt.value
                                                ? 'bg-[#0F1F42] font-medium text-[#FBF8F1]'
                                                : 'text-[#0F1F42] hover:bg-[#FBF8F1]'
                                        "
                                    >
                                        <span>{{ opt.label }}</span>
                                        <Check v-if="t.importance === opt.value" class="h-3.5 w-3.5 text-[#D4A843]" />
                                    </button>
                                </div>
                            </div>

                            <!-- Custom Task Due DatePicker -->
                            <div class="relative flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="toggleDatePicker({ kind: 'task', key: t.key }, t.due_date)"
                                    class="flex h-10 min-w-36 items-center justify-between gap-2 rounded-lg border bg-white px-3 text-sm transition-all"
                                    :class="
                                        isPickerOpen({ kind: 'task', key: t.key })
                                            ? 'border-[#D4A843] ring-2 ring-[#D4A843]/30'
                                            : 'border-slate-300 hover:border-[#D4A843]/70'
                                    "
                                >
                                    <span class="flex items-center gap-1.5">
                                        <CalendarDays class="h-3.5 w-3.5 text-[#B88B28]" />
                                        <span :class="t.due_date ? 'font-medium text-[#0F1F42]' : 'text-slate-400'">
                                            {{ formatDisplayDate(t.due_date) }}
                                        </span>
                                    </span>
                                </button>
                                <button
                                    v-if="t.due_date"
                                    type="button"
                                    @click="t.due_date = ''"
                                    class="flex h-10 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition-colors hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                    title="Clear due date"
                                >
                                    <X class="h-3.5 w-3.5" />
                                </button>

                                <div
                                    v-if="isPickerOpen({ kind: 'task', key: t.key })"
                                    class="absolute right-0 top-[calc(100%+6px)] z-40 w-72 rounded-xl border border-slate-200 bg-white p-3.5 shadow-xl shadow-[#0F1F42]/10"
                                >
                                    <div class="mb-3 flex items-center justify-between">
                                        <button type="button" @click="shiftMonth(-1)" class="rounded-lg px-2 py-1 text-xs font-semibold text-[#0F1F42] hover:bg-[#FBF8F1]">‹</button>
                                        <span class="font-serif text-sm font-semibold text-[#0F1F42]">
                                            {{ monthNames[calendarCursor.getMonth()] }} {{ calendarCursor.getFullYear() }}
                                        </span>
                                        <button type="button" @click="shiftMonth(1)" class="rounded-lg px-2 py-1 text-xs font-semibold text-[#0F1F42] hover:bg-[#FBF8F1]">›</button>
                                    </div>

                                    <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-slate-400">
                                        <span v-for="d in dayLabels" :key="d">{{ d }}</span>
                                    </div>

                                    <div class="mt-1.5 grid grid-cols-7 gap-1">
                                        <button
                                            v-for="cell in calendarDays"
                                            :key="cell.iso"
                                            type="button"
                                            @click="setPickerValue(cell.iso)"
                                            class="flex h-8 w-full items-center justify-center rounded-lg text-xs transition-colors"
                                            :class="[
                                                t.due_date === cell.iso
                                                    ? 'bg-[#0F1F42] font-semibold text-[#D4A843]'
                                                    : cell.inMonth
                                                      ? 'text-[#0F1F42] hover:bg-[#FBF8F1]'
                                                      : 'text-slate-300 hover:bg-[#FBF8F1]/60',
                                                cell.isToday && t.due_date !== cell.iso ? 'ring-1 ring-[#D4A843]' : '',
                                            ]"
                                        >
                                            {{ cell.day }}
                                        </button>
                                    </div>

                                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs">
                                        <button type="button" @click="clearPickerDate" class="font-medium text-slate-500 hover:text-red-600">Clear</button>
                                        <button type="button" @click="pickToday" class="font-semibold text-[#B88B28] hover:text-[#0F1F42]">Today</button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center">
                                <button
                                    type="button"
                                    @click="move(stage.tasks, ti, -1)"
                                    class="rounded-lg p-1.5 text-slate-500 transition-colors hover:bg-white hover:text-[#0F1F42]"
                                    title="Move up"
                                >
                                    <ArrowUp class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    @click="move(stage.tasks, ti, 1)"
                                    class="rounded-lg p-1.5 text-slate-500 transition-colors hover:bg-white hover:text-[#0F1F42]"
                                    title="Move down"
                                >
                                    <ArrowDown class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    @click="removeTask(stage, ti)"
                                    class="rounded-lg p-1.5 text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
                                    title="Delete task"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <details v-if="otherTasks(t).length" class="text-xs">
                            <summary class="cursor-pointer font-medium text-slate-600 hover:text-[#0F1F42]">
                                Depends on ({{ t.depends_on.length }})
                            </summary>
                            <div class="mt-2 space-y-1.5 rounded-lg border border-slate-200 bg-white p-2.5">
                                <label
                                    v-for="o in otherTasks(t)"
                                    :key="o.key"
                                    class="flex cursor-pointer items-center gap-2 text-slate-700"
                                >
                                    <input
                                        type="checkbox"
                                        class="rounded border-slate-300 text-[#0F1F42] focus:ring-[#D4A843]"
                                        :checked="t.depends_on.includes(o.key)"
                                        @change="toggleDep(t, o.key)"
                                    />
                                    <span>{{ o.label }}</span>
                                </label>
                            </div>
                        </details>
                    </div>

                    <button
                        type="button"
                        @click="addTask(stage)"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:border-[#D4A843] hover:bg-[#FBF8F1] hover:text-[#0F1F42]"
                    >
                        <Plus class="h-3.5 w-3.5 text-[#B88B28]" />
                        Add task
                    </button>
                </div>

                <!-- Error -->
                <div
                    v-if="planErrors.length"
                    class="space-y-1 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                >
                    <p v-for="e in planErrors" :key="e">{{ e }}</p>
                </div>

                <!-- Aksi -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <button
                        v-if="planForm.plan.stages.length > 0"
                        type="button"
                        @click="addStage()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <Plus class="h-4 w-4 text-[#B88B28]" />
                        Add stage
                    </button>
                    <span v-else />

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="savePlan"
                            :disabled="planForm.processing || !planForm.isDirty"
                            class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-[#0F1F42] transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ planForm.processing ? 'Saving...' : 'Save plan' }}
                        </button>
                        <button
                            type="button"
                            @click="generate"
                            :disabled="!canGenerate"
                            class="inline-flex items-center gap-2 rounded-md bg-[#D4A843] px-4 py-2 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Rocket class="h-4 w-4" />
                            Create project
                        </button>
                    </div>
                </div>
                <p v-if="!canGenerate" class="text-right text-xs text-slate-500">
                    Save the plan first to enable "Create project".
                </p>
            </div>
        </div>
    </div>
</template>