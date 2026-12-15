<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowLeft, ArrowUp, FolderKanban, Plus, Rocket, Trash2, Sparkles } from 'lucide-vue-next';
import { computed, ref } from 'vue';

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
    <Head :title="item.title" />

    <div class="mx-auto w-full max-w-4xl space-y-6 p-6">
        <div class="flex items-center justify-between">
            <Link href="/inbox" class="flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground">
                <ArrowLeft class="h-4 w-4" />
                Back to Inbox
            </Link>
            <button
                @click="destroy"
                class="flex items-center gap-1.5 rounded-lg border border-red-500/30 px-3 py-1.5 text-xs text-red-400 transition-colors hover:bg-red-500/10"
            >
                <Trash2 class="h-3.5 w-3.5" />
                Delete
            </button>
        </div>

        <!-- Sudah dijadikan project -->
        <div
            v-if="item.status === 'converted' && item.project_id"
            class="flex items-center justify-between rounded-xl border border-green-500/30 bg-green-500/10 p-4"
        >
            <div class="flex items-center gap-2 text-sm text-green-400">
                <FolderKanban class="h-4 w-4" />
                This work has been turned into a project.
            </div>
            <Link
                :href="`/projects/${item.project_id}`"
                class="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground hover:bg-primary/90"
            >
                Open project
            </Link>
        </div>

        <!-- Detail pekerjaan -->
        <div class="space-y-4 rounded-xl border bg-card p-6">
            <input
                v-model="form.title"
                class="w-full bg-transparent text-2xl font-bold placeholder:text-muted-foreground focus:outline-none"
                placeholder="Title"
            />
            <p v-if="form.errors.title" class="text-xs text-red-500">{{ form.errors.title }}</p>

            <div class="border-t" />

            <div class="space-y-1">
                <label class="text-xs text-muted-foreground">Brief / instructions</label>
                <textarea
                    v-model="form.brief"
                    rows="6"
                    class="w-full resize-none bg-transparent text-sm leading-relaxed placeholder:text-muted-foreground focus:outline-none"
                    placeholder="Describe the goal, requirements, constraints, and references."
                />
            </div>

            <div class="flex items-end justify-between gap-3">
                <div class="space-y-1">
                    <label class="text-xs text-muted-foreground">Deadline</label>
                    <input
                        v-model="form.deadline"
                        type="date"
                        class="rounded-lg border bg-card px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                    />
                </div>
                <button
                    @click="save"
                    :disabled="form.processing || !form.isDirty"
                    class="rounded-lg bg-primary px-5 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                >
                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                </button>
            </div>
        </div>

        <!-- Plan editor -->
        <div v-if="item.status !== 'converted'" class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Project plan</h2>
                    <p class="text-xs text-muted-foreground">
                        Break this work into stages and tasks yourself, or let AI draft it from your brief.
                        Nothing is created until you review the plan and click "Create project".
                    </p>
                </div>
                <button
                    @click="generateWithAi"
                    :disabled="aiLoading"
                    class="flex items-center gap-2 rounded-lg border border-primary/40 bg-primary/10 px-4 py-2 text-sm font-medium text-primary hover:bg-primary/20 disabled:opacity-60"
                >
                    <Sparkles class="h-4 w-4" :class="{ 'animate-pulse': aiLoading }" />
                    {{ aiLoading ? 'Generating...' : 'Generate with AI' }}
                </button>
            </div>

            <p class="text-xs text-muted-foreground">
                The title, brief, and deadline are sent to the AI provider to draft the plan.
            </p>

            <div
                v-if="aiError"
                class="rounded-lg border border-red-500/30 bg-red-500/10 p-3 text-sm text-red-400"
            >
                {{ aiError }}
            </div>

            <div class="space-y-3 rounded-xl border bg-card p-5">
                <div class="space-y-1">
                    <label class="text-xs text-muted-foreground">Project name *</label>
                    <input
                        v-model="planForm.plan.project.name"
                        class="w-full rounded-lg border bg-transparent px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                    />
                </div>
                <div class="space-y-1">
                    <label class="text-xs text-muted-foreground">Project description</label>
                    <textarea
                        v-model="planForm.plan.project.description"
                        rows="2"
                        class="w-full rounded-lg border bg-transparent px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                    />
                </div>
            </div>

            <div
                v-if="planForm.plan.stages.length === 0"
                class="space-y-3 rounded-xl border border-dashed p-6 text-center"
            >
                <p class="text-sm text-muted-foreground">No stages yet.</p>
                <div class="flex justify-center gap-2">
                    <button @click="addDefaultStages" class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90">
                        Use default stages
                    </button>
                    <button @click="addStage()" class="rounded-lg border px-4 py-2 text-sm hover:bg-accent">
                        Add empty stage
                    </button>
                </div>
            </div>

            <!-- Stages -->
            <div
                v-for="(stage, si) in planForm.plan.stages"
                :key="si"
                class="space-y-3 rounded-xl border bg-card p-5"
            >
                <div class="flex items-center gap-2">
                    <span class="shrink-0 text-xs font-semibold uppercase tracking-wide text-primary">
                        Stage {{ si + 1 }}
                    </span>
                    <input
                        v-model="stage.name"
                        placeholder="Stage name"
                        class="flex-1 rounded-lg border bg-transparent px-3 py-1.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-primary"
                    />
                    <button @click="move(planForm.plan.stages, si, -1)" class="rounded p-1.5 text-muted-foreground hover:bg-accent" title="Move up">
                        <ArrowUp class="h-4 w-4" />
                    </button>
                    <button @click="move(planForm.plan.stages, si, 1)" class="rounded p-1.5 text-muted-foreground hover:bg-accent" title="Move down">
                        <ArrowDown class="h-4 w-4" />
                    </button>
                    <button @click="removeStage(si)" class="rounded p-1.5 text-muted-foreground hover:text-red-400" title="Delete stage">
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>

                <!-- Tasks -->
                <div v-for="(t, ti) in stage.tasks" :key="t.key" class="space-y-2 rounded-lg border p-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            v-model="t.title"
                            placeholder="Task title"
                            class="min-w-48 flex-1 rounded-lg border bg-transparent px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                        />
                        <select v-model.number="t.importance" class="rounded-lg border bg-card px-2 py-1.5 text-sm">
                            <option :value="1">Low</option>
                            <option :value="2">Medium</option>
                            <option :value="3">High</option>
                        </select>
                        <input v-model="t.due_date" type="date" class="rounded-lg border bg-card px-2 py-1.5 text-sm" />
                        <div class="flex items-center">
                            <button @click="move(stage.tasks, ti, -1)" class="rounded p-1.5 text-muted-foreground hover:bg-accent" title="Move up">
                                <ArrowUp class="h-4 w-4" />
                            </button>
                            <button @click="move(stage.tasks, ti, 1)" class="rounded p-1.5 text-muted-foreground hover:bg-accent" title="Move down">
                                <ArrowDown class="h-4 w-4" />
                            </button>
                            <button @click="removeTask(stage, ti)" class="rounded p-1.5 text-muted-foreground hover:text-red-400" title="Delete task">
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <details v-if="otherTasks(t).length" class="text-xs">
                        <summary class="cursor-pointer text-muted-foreground">
                            Depends on ({{ t.depends_on.length }})
                        </summary>
                        <div class="mt-2 space-y-1 rounded-lg border p-2">
                            <label v-for="o in otherTasks(t)" :key="o.key" class="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    :checked="t.depends_on.includes(o.key)"
                                    @change="toggleDep(t, o.key)"
                                />
                                <span>{{ o.label }}</span>
                            </label>
                        </div>
                    </details>
                </div>

                <button
                    @click="addTask(stage)"
                    class="flex items-center gap-1.5 rounded-lg border border-dashed px-3 py-1.5 text-xs text-muted-foreground hover:bg-accent hover:text-foreground"
                >
                    <Plus class="h-3.5 w-3.5" />
                    Add task
                </button>
            </div>

            <!-- Error -->
            <div
                v-if="planErrors.length"
                class="space-y-1 rounded-lg border border-red-500/30 bg-red-500/10 p-3 text-sm text-red-400"
            >
                <p v-for="e in planErrors" :key="e">{{ e }}</p>
            </div>

            <!-- Aksi -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button
                    v-if="planForm.plan.stages.length > 0"
                    @click="addStage()"
                    class="flex items-center gap-1.5 rounded-lg border px-3 py-2 text-sm hover:bg-accent"
                >
                    <Plus class="h-4 w-4" />
                    Add stage
                </button>
                <span v-else />

                <div class="flex items-center gap-2">
                    <button
                        @click="savePlan"
                        :disabled="planForm.processing || !planForm.isDirty"
                        class="rounded-lg border px-4 py-2 text-sm hover:bg-accent disabled:opacity-50"
                    >
                        {{ planForm.processing ? 'Saving...' : 'Save plan' }}
                    </button>
                    <button
                        @click="generate"
                        :disabled="!canGenerate"
                        class="flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                    >
                        <Rocket class="h-4 w-4" />
                        Create project
                    </button>
                </div>
            </div>
            <p v-if="!canGenerate" class="text-right text-xs text-muted-foreground">
                Save the plan first to enable "Create project".
            </p>
        </div>
    </div>
</template>