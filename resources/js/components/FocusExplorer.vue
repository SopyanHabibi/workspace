<script setup lang="ts">
import {
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Circle,
    Clock,
    FileText,
    Loader2,
    Lock,
    RotateCcw,
    Sparkles,
    XCircle,
} from 'lucide-vue-next';
import { computed, reactive } from 'vue';

interface ExplorerTask {
    id: number;
    title: string;
    status: 'todo' | 'in_progress' | 'done';
    blocked: boolean;
}

interface ExplorerStage {
    id: number;
    name: string;
    tasks: ExplorerTask[];
}

interface DraftItem {
    id: number;
    task_id: number;
    task_title: string | null;
    status: 'queued' | 'generating' | 'ready' | 'failed';
    error: string | null;
}

const props = defineProps<{
    explorer: { project: string; stages: ExplorerStage[]; unstaged: ExplorerTask[] };
    currentTaskId: number;
    drafts: DraftItem[];
    activeDraftId: number | null;
}>();

const emit = defineEmits<{
    navigate: [taskId: number];
    'open-draft': [id: number];
    'retry-draft': [id: number];
}>();

const collapsed = reactive<Record<string, boolean>>({});

const statusIcon = { todo: Circle, in_progress: Clock, done: CheckCircle2 } as const;
const statusColor = {
    todo: 'text-slate-400',
    in_progress: 'text-[#B88B28]',
    done: 'text-emerald-600',
} as const;

const groups = computed(() => {
    const list = props.explorer.stages.map((s) => ({ key: `stage-${s.id}`, name: s.name, tasks: s.tasks }));

    if (props.explorer.unstaged.length) {
        list.push({
            key: 'none',
            name: props.explorer.stages.length ? 'No stage' : 'Tasks',
            tasks: props.explorer.unstaged,
        });
    }

    return list;
});

const readyByTask = computed(() => {
    const ids = new Set<number>();

    props.drafts.forEach((d) => d.status === 'ready' && ids.add(d.task_id));

    return ids;
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col overflow-y-auto bg-[#FBF8F1] text-sm text-[#111D35]">
        <p class="px-3 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-[#B88B28]">Explorer</p>
        <p class="truncate px-3 pb-2 font-serif text-xs font-semibold text-[#0F1F42]">{{ explorer.project }}</p>

        <div v-for="g in groups" :key="g.key" class="pb-1">
            <button
                @click="collapsed[g.key] = !collapsed[g.key]"
                class="flex w-full items-center gap-1 px-2 py-1 text-xs font-semibold text-slate-600 transition-colors hover:text-[#0F1F42]"
            >
                <ChevronRight v-if="collapsed[g.key]" class="h-3.5 w-3.5 shrink-0 text-[#B88B28]" />
                <ChevronDown v-else class="h-3.5 w-3.5 shrink-0 text-[#B88B28]" />
                <span class="truncate">{{ g.name }}</span>
                <span class="ml-auto font-normal text-slate-400">{{ g.tasks.length }}</span>
            </button>

            <ul v-show="!collapsed[g.key]" class="space-y-0.5 px-1">
                <li v-for="t in g.tasks" :key="t.id">
                    <div
                        v-if="t.blocked"
                        class="flex items-center gap-2 rounded-md py-1.5 pl-6 pr-2 text-slate-400"
                        title="Blocked: finish the tasks it depends on first"
                    >
                        <Lock class="h-3.5 w-3.5 shrink-0" />
                        <span class="truncate">{{ t.title }}</span>
                    </div>

                    <a
                        v-else
                        :href="`/focus/${t.id}`"
                        @click.prevent="emit('navigate', t.id)"
                        class="flex items-center gap-2 rounded-md py-1.5 pl-6 pr-2 transition-colors"
                        :class="
                            t.id === currentTaskId
                                ? 'bg-[#0F1F42] font-medium text-[#E0B756]'
                                : 'text-slate-700 hover:bg-white hover:text-[#0F1F42]'
                        "
                    >
                        <component
                            :is="statusIcon[t.status]"
                            class="h-3.5 w-3.5 shrink-0"
                            :class="t.id === currentTaskId ? 'text-[#D4A843]' : statusColor[t.status]"
                        />
                        <span class="truncate">{{ t.title }}</span>
                        <Sparkles
                            v-if="readyByTask.has(t.id)"
                            class="ml-auto h-3 w-3 shrink-0"
                            :class="t.id === currentTaskId ? 'text-[#E0B756]' : 'text-[#B88B28]'"
                            title="AI draft ready"
                        />
                    </a>
                </li>
            </ul>
        </div>

        <p class="mt-2 px-3 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-[#B88B28]">AI drafts</p>

        <p v-if="drafts.length === 0" class="px-3 pb-3 text-xs text-slate-500">
            No drafts yet. Ask the assistant to draft tasks.
        </p>

        <ul class="space-y-0.5 px-1 pb-3">
            <li v-for="d in drafts" :key="d.id">
                <button
                    v-if="d.status === 'ready'"
                    @click="emit('open-draft', d.id)"
                    class="flex w-full items-center gap-2 rounded-md py-1.5 pl-3 pr-2 text-left transition-colors"
                    :class="
                        d.id === activeDraftId
                            ? 'bg-[#0F1F42] font-medium text-[#E0B756]'
                            : 'text-slate-700 hover:bg-white hover:text-[#0F1F42]'
                    "
                >
                    <FileText
                        class="h-3.5 w-3.5 shrink-0"
                        :class="d.id === activeDraftId ? 'text-[#D4A843]' : 'text-[#B88B28]'"
                    />
                    <span class="truncate">{{ d.task_title ?? 'Draft' }}.md</span>
                </button>

                <div
                    v-else-if="d.status === 'failed'"
                    class="flex items-center gap-2 rounded-md py-1.5 pl-3 pr-2 text-rose-600"
                    :title="d.error ?? ''"
                >
                    <XCircle class="h-3.5 w-3.5 shrink-0" />
                    <span class="truncate">{{ d.task_title ?? 'Draft' }}</span>
                    <button
                        @click="emit('retry-draft', d.id)"
                        class="ml-auto shrink-0 text-slate-400 transition-colors hover:text-[#0F1F42]"
                        title="Retry"
                    >
                        <RotateCcw class="h-3.5 w-3.5" />
                    </button>
                </div>

                <div v-else class="flex items-center gap-2 rounded-md py-1.5 pl-3 pr-2 text-slate-500">
                    <Loader2 class="h-3.5 w-3.5 shrink-0 animate-spin text-[#B88B28]" />
                    <span class="truncate">{{ d.task_title ?? 'Draft' }}</span>
                    <span class="ml-auto shrink-0 text-[11px] text-[#9C731B]">
                        {{ d.status === 'queued' ? 'queued' : 'writing' }}
                    </span>
                </div>
            </li>
        </ul>
    </div>
</template>