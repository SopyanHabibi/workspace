<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import {
    CheckCircle2,
    Circle,
    CirclePlus,
    FileText,
    NotebookPen,
    Plus,
    Timer,
    Trash2,
} from "lucide-vue-next";

interface ChecklistItem {
    id: number;
    title: string;
    is_done: boolean;
}

export interface ActivityItem {
    type: "created" | "completed" | "focus" | "draft";
    label: string;
    at: string;
}

const props = withDefaults(
    defineProps<{
        task: {
            id: number;
            title: string;
            description: string | null;
            status: string;
            importance: number;
            due_at: string | null;
            stage: string | null;
        };
        checklist: ChecklistItem[];
        notes: { id: number; title: string; content: string | null }[];
        documents: { id: number; original_name: string; size_formatted: string }[];
        activity?: ActivityItem[];
    }>(),
    {
        activity: () => [],
    },
);

const opts = { preserveState: true, preserveScroll: true } as const;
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

const itemForm = useForm({ title: "" });

const activityIcon = {
    created: CirclePlus,
    completed: CheckCircle2,
    focus: Timer,
    draft: FileText,
} as const;
const activityColor = {
    created: "text-slate-400",
    completed: "text-emerald-600",
    focus: "text-[#B88B28]",
    draft: "text-[#0F1F42]",
} as const;

function formatWhen(value: string): string {
    return new Date(value).toLocaleString("id-ID", {
        day: "numeric",
        month: "short",
        hour: "2-digit",
        minute: "2-digit",
    });
}

function addItem() {
    if (!itemForm.title.trim()) return;

    itemForm.post(`/focus/${props.task.id}/checklist`, {
        ...opts,
        onSuccess: () => itemForm.reset(),
    });
}

function toggleItem(item: ChecklistItem) {
    router.patch(`/checklist/${item.id}`, {}, opts);
}

function removeItem(item: ChecklistItem) {
    router.delete(`/checklist/${item.id}`, opts);
}

function formatDue(value: string | null): string {
    if (!value) return "No deadline";

    return new Date(value).toLocaleString("id-ID", {
        dateStyle: "medium",
        timeStyle: "short",
    });
}
</script>

<template>
    <div class="h-full overflow-y-auto bg-[#FBF8F1]/40 text-[#111D35]">
        <div class="mx-auto max-w-3xl space-y-5 p-6">
            <div class="space-y-2">
                <div
                    v-if="task.stage"
                    class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#B88B28]"
                >
                    <span class="h-[1px] w-4 bg-[#B88B28]" />
                    {{ task.stage }}
                </div>
                <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#0F1F42]">
                    {{ task.title }}
                </h1>
                <p
                    v-if="task.description"
                    class="text-sm leading-relaxed text-slate-600"
                >
                    {{ task.description }}
                </p>
                <div class="flex flex-wrap items-center gap-2 pt-0.5 text-xs text-slate-500">
                    <span
                        class="rounded-full px-2.5 py-0.5 font-medium"
                        :class="importanceStyle[task.importance]"
                    >
                        Importance: {{ importanceLabel[task.importance] }}
                    </span>
                    <span>·</span>
                    <span>{{ formatDue(task.due_at) }}</span>
                </div>
            </div>

            <!-- Checklist -->
            <section class="space-y-3 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5">
                <div class="flex items-center justify-between">
                    <h2 class="font-serif text-base font-semibold text-[#0F1F42]">Checklist</h2>
                    <span class="rounded-full bg-[#FBF8F1] px-2.5 py-0.5 text-xs font-medium text-[#0F1F42]">
                        {{ checklist.filter((c) => c.is_done).length }}/{{ checklist.length }}
                    </span>
                </div>

                <p
                    v-if="checklist.length === 0"
                    class="text-xs text-slate-500"
                >
                    Break this task into small steps.
                </p>

                <ul class="space-y-1.5">
                    <li
                        v-for="c in checklist"
                        :key="c.id"
                        class="group flex items-center gap-2 rounded-lg px-2 py-1.5 transition-colors hover:bg-[#FBF8F1]/80"
                    >
                        <button @click="toggleItem(c)" class="shrink-0">
                            <CheckCircle2
                                v-if="c.is_done"
                                class="h-4 w-4 text-emerald-600"
                            />
                            <Circle
                                v-else
                                class="h-4 w-4 text-slate-400 transition-colors hover:text-[#0F1F42]"
                            />
                        </button>
                        <span
                            class="flex-1 text-sm text-[#111D35]"
                            :class="{
                                'text-slate-400 line-through': c.is_done,
                            }"
                        >
                            {{ c.title }}
                        </span>
                        <button
                            @click="removeItem(c)"
                            class="shrink-0 text-slate-400 opacity-0 transition-opacity hover:text-rose-600 group-hover:opacity-100"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </li>
                </ul>

                <div class="flex gap-2 pt-1">
                    <input
                        v-model="itemForm.title"
                        placeholder="Add a step..."
                        class="flex-1 rounded-lg border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                        @keydown.enter="addItem"
                    />
                    <button
                        @click="addItem"
                        class="flex items-center justify-center rounded-lg bg-[#D4A843] px-3 text-[#0F1F42] shadow-sm transition-colors hover:bg-[#E0B756] active:scale-95"
                        title="Add step"
                    >
                        <Plus class="h-4 w-4" />
                    </button>
                </div>
            </section>

            <!-- Linked notes -->
            <section class="space-y-2.5 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5">
                <div class="flex items-center gap-2">
                    <NotebookPen class="h-4 w-4 text-[#B88B28]" />
                    <h2 class="font-serif text-base font-semibold text-[#0F1F42]">Linked notes</h2>
                </div>
                <p
                    v-if="notes.length === 0"
                    class="text-xs text-slate-500"
                >
                    No notes linked to this task.
                </p>
                <a
                    v-for="n in notes"
                    :key="n.id"
                    :href="`/notes/${n.id}`"
                    target="_blank"
                    rel="noopener"
                    class="block rounded-lg border border-slate-200/80 bg-[#FBF8F1]/50 p-3 transition-colors hover:border-[#D4A843]/60 hover:bg-[#FBF8F1]"
                >
                    <p class="text-sm font-semibold text-[#0F1F42]">{{ n.title }}</p>
                    <p
                        v-if="n.content"
                        class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-slate-600"
                    >
                        {{ n.content }}
                    </p>
                </a>
            </section>

            <!-- Related documents -->
            <section class="space-y-2.5 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5">
                <div class="flex items-center gap-2">
                    <FileText class="h-4 w-4 text-[#B88B28]" />
                    <h2 class="font-serif text-base font-semibold text-[#0F1F42]">Related documents</h2>
                </div>
                <p
                    v-if="documents.length === 0"
                    class="text-xs text-slate-500"
                >
                    No documents attached to this task.
                </p>
                <a
                    v-for="d in documents"
                    :key="d.id"
                    :href="`/documents/${d.id}/preview`"
                    target="_blank"
                    rel="noopener"
                    class="flex items-center justify-between rounded-lg border border-slate-200/80 bg-[#FBF8F1]/50 p-3 transition-colors hover:border-[#D4A843]/60 hover:bg-[#FBF8F1]"
                >
                    <span class="truncate text-sm font-medium text-[#0F1F42]">{{ d.original_name }}</span>
                    <span class="ml-2 shrink-0 text-xs text-slate-500">{{ d.size_formatted }}</span>
                </a>
            </section>

            <!-- Activity -->
            <section class="space-y-3 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/5">
                <h2 class="font-serif text-base font-semibold text-[#0F1F42]">Activity</h2>

                <p
                    v-if="!activity.length"
                    class="text-xs text-slate-500"
                >
                    No activity recorded yet.
                </p>

                <ol v-else class="space-y-3">
                    <li
                        v-for="(a, i) in activity"
                        :key="i"
                        class="flex items-start gap-2.5 text-sm"
                    >
                        <component
                            :is="activityIcon[a.type]"
                            class="mt-0.5 h-4 w-4 shrink-0"
                            :class="activityColor[a.type]"
                        />
                        <div class="min-w-0">
                            <p class="truncate font-medium text-[#0F1F42]">{{ a.label }}</p>
                            <p class="text-xs text-slate-500">
                                {{ formatWhen(a.at) }}
                            </p>
                        </div>
                    </li>
                </ol>
            </section>
        </div>
    </div>
</template>