<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CalendarDays, FolderKanban, Inbox, Plus, X } from 'lucide-vue-next';
import { ref } from 'vue';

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

const form = useForm({
    title: '',
    brief: '',
    deadline: '',
});

const statusStyle: Record<string, string> = {
    draft: 'bg-muted text-muted-foreground',
    planned: 'bg-yellow-500/15 text-yellow-400',
    converted: 'bg-green-500/15 text-green-400',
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
    return new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}
</script>

<template>
    <Head title="Work Inbox" />

    <div class="mx-auto w-full max-w-5xl space-y-6 p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Work Inbox</h1>
                <p class="text-sm text-muted-foreground">
                    Capture new work here, then turn it into a structured project.
                </p>
            </div>
            <button
                @click="showForm = !showForm"
                class="flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
            >
                <Plus class="h-4 w-4" />
                New Work
            </button>
        </div>

        <div v-if="showForm" class="space-y-4 rounded-xl border bg-card p-5">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">New Work</h2>
                <button @click="showForm = false" class="text-muted-foreground hover:text-foreground">
                    <X class="h-4 w-4" />
                </button>
            </div>

            <div class="space-y-1">
                <label class="text-xs text-muted-foreground">What needs to be done? *</label>
                <input
                    v-model="form.title"
                    placeholder="e.g. Build a simple company website"
                    class="w-full rounded-lg border bg-transparent px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                />
                <p v-if="form.errors.title" class="text-xs text-red-500">{{ form.errors.title }}</p>
            </div>

            <div class="space-y-1">
                <label class="text-xs text-muted-foreground">Brief / instructions</label>
                <textarea
                    v-model="form.brief"
                    rows="4"
                    placeholder="Describe the goal, requirements, constraints, and any reference material you have."
                    class="w-full rounded-lg border bg-transparent px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                />
            </div>

            <div class="space-y-1">
                <label class="text-xs text-muted-foreground">Deadline</label>
                <input
                    v-model="form.deadline"
                    type="date"
                    class="rounded-lg border bg-card px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                />
            </div>

            <div class="flex justify-end gap-2">
                <button @click="showForm = false" class="rounded-lg border px-4 py-2 text-sm hover:bg-accent">
                    Cancel
                </button>
                <button
                    @click="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
                >
                    Add to Inbox
                </button>
            </div>
        </div>

        <div v-if="items.length === 0" class="flex flex-col items-center gap-2 rounded-xl border border-dashed p-12 text-center">
            <Inbox class="h-8 w-8 text-muted-foreground" />
            <p class="text-sm text-muted-foreground">Your inbox is empty. Add the first piece of work.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <Link
                v-for="item in items"
                :key="item.id"
                :href="`/inbox/${item.id}`"
                class="block space-y-3 rounded-xl border bg-card p-5 transition-colors hover:border-primary/50"
            >
                <div class="flex items-start justify-between gap-2">
                    <h3 class="font-semibold">{{ item.title }}</h3>
                    <span
                        class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="statusStyle[item.status]"
                    >
                        {{ statusLabel[item.status] }}
                    </span>
                </div>

                <p v-if="item.brief" class="line-clamp-2 text-sm text-muted-foreground">
                    {{ item.brief }}
                </p>

                <div class="flex items-center justify-between border-t pt-3 text-xs text-muted-foreground">
                    <span class="flex items-center gap-1.5">
                        <CalendarDays class="h-3.5 w-3.5" />
                        {{ formatDate(item.deadline) }}
                    </span>
                    <span v-if="item.project_id" class="flex items-center gap-1.5 text-primary">
                        <FolderKanban class="h-3.5 w-3.5" />
                        Project created
                    </span>
                </div>
            </Link>
        </div>
    </div>
</template>