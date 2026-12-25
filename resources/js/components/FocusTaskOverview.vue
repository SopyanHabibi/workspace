<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import {
    CheckCircle2,
    CirclePlus,
    Circle,
    FileText,
    NotebookPen,
    Plus,
    Trash2,
    Timer,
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

const itemForm = useForm({ title: "" });

const activityIcon = {
    created: CirclePlus,
    completed: CheckCircle2,
    focus: Timer,
    draft: FileText,
} as const;
const activityColor = {
    created: "text-muted-foreground",
    completed: "text-green-500",
    focus: "text-primary",
    draft: "text-purple-400",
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
    <div class="h-full overflow-y-auto">
        <div class="mx-auto max-w-3xl space-y-6 p-6">
            <div class="space-y-1.5">
                <p
                    v-if="task.stage"
                    class="text-xs font-semibold uppercase tracking-wider text-primary"
                >
                    {{ task.stage }}
                </p>
                <h1 class="text-xl font-semibold">{{ task.title }}</h1>
                <p
                    v-if="task.description"
                    class="text-sm text-muted-foreground"
                >
                    {{ task.description }}
                </p>
                <p class="text-xs text-muted-foreground">
                    Importance: {{ importanceLabel[task.importance] }} ·
                    {{ formatDue(task.due_at) }}
                </p>
            </div>

            <section class="space-y-3 rounded-xl border bg-card p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold">Checklist</h2>
                    <span class="text-xs text-muted-foreground">
                        {{ checklist.filter((c) => c.is_done).length }}/{{
                            checklist.length
                        }}
                    </span>
                </div>

                <p
                    v-if="checklist.length === 0"
                    class="text-xs text-muted-foreground"
                >
                    Break this task into small steps.
                </p>

                <ul class="space-y-1.5">
                    <li
                        v-for="c in checklist"
                        :key="c.id"
                        class="group flex items-center gap-2"
                    >
                        <button @click="toggleItem(c)" class="shrink-0">
                            <CheckCircle2
                                v-if="c.is_done"
                                class="h-4 w-4 text-green-500"
                            />
                            <Circle
                                v-else
                                class="h-4 w-4 text-muted-foreground"
                            />
                        </button>
                        <span
                            class="flex-1 text-sm"
                            :class="{
                                'text-muted-foreground line-through': c.is_done,
                            }"
                            >{{ c.title }}</span
                        >
                        <button
                            @click="removeItem(c)"
                            class="shrink-0 text-muted-foreground opacity-0 transition-opacity hover:text-red-400 group-hover:opacity-100"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </li>
                </ul>

                <div class="flex gap-2">
                    <input
                        v-model="itemForm.title"
                        placeholder="Add a step..."
                        class="flex-1 rounded-lg border bg-transparent px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                        @keydown.enter="addItem"
                    />
                    <button
                        @click="addItem"
                        class="flex items-center rounded-lg bg-primary px-3 text-primary-foreground hover:bg-primary/90"
                    >
                        <Plus class="h-4 w-4" />
                    </button>
                </div>
            </section>

            <section class="space-y-2 rounded-xl border bg-card p-4">
                <div class="flex items-center gap-2">
                    <NotebookPen class="h-4 w-4 text-muted-foreground" />
                    <h2 class="text-sm font-semibold">Linked notes</h2>
                </div>
                <p
                    v-if="notes.length === 0"
                    class="text-xs text-muted-foreground"
                >
                    No notes linked to this task.
                </p>
                <a
                    v-for="n in notes"
                    :key="n.id"
                    :href="`/notes/${n.id}`"
                    target="_blank"
                    rel="noopener"
                    class="block rounded-lg border p-2.5 hover:bg-accent"
                >
                    <p class="text-sm font-medium">{{ n.title }}</p>
                    <p
                        v-if="n.content"
                        class="line-clamp-2 text-xs text-muted-foreground"
                    >
                        {{ n.content }}
                    </p>
                </a>
            </section>

            <section class="space-y-2 rounded-xl border bg-card p-4">
                <div class="flex items-center gap-2">
                    <FileText class="h-4 w-4 text-muted-foreground" />
                    <h2 class="text-sm font-semibold">Related documents</h2>
                </div>
                <p
                    v-if="documents.length === 0"
                    class="text-xs text-muted-foreground"
                >
                    No documents attached to this task.
                </p>
                <a
                    v-for="d in documents"
                    :key="d.id"
                    :href="`/documents/${d.id}/preview`"
                    target="_blank"
                    rel="noopener"
                    class="flex items-center justify-between rounded-lg border p-2.5 hover:bg-accent"
                >
                    <span class="truncate text-sm">{{ d.original_name }}</span>
                    <span class="ml-2 shrink-0 text-xs text-muted-foreground">{{
                        d.size_formatted
                    }}</span>
                </a>
            </section>

            <section class="space-y-2 rounded-xl border bg-card p-4">
                <h2 class="text-sm font-semibold">Activity</h2>

                <p
                    v-if="!activity.length"
                    class="text-xs text-muted-foreground"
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
                            <p class="truncate">{{ a.label }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ formatWhen(a.at) }}
                            </p>
                        </div>
                    </li>
                </ol>
            </section>
        </div>
    </div>
</template>