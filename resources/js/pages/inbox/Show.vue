<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Trash2 } from 'lucide-vue-next';

interface WorkItem {
    id: number;
    title: string;
    brief: string | null;
    deadline: string | null;
    status: 'draft' | 'planned' | 'converted';
    project_id: number | null;
}

const props = defineProps<{ item: WorkItem }>();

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
</script>

<template>
    <Head :title="item.title" />

    <div class="mx-auto w-full max-w-3xl space-y-6 p-6">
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
                    rows="10"
                    class="w-full resize-none bg-transparent text-sm leading-relaxed placeholder:text-muted-foreground focus:outline-none"
                    placeholder="Describe the goal, requirements, constraints, and references."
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
        </div>

        <div class="flex justify-end">
            <button
                @click="save"
                :disabled="form.processing || !form.isDirty"
                class="rounded-lg bg-primary px-5 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50"
            >
                {{ form.processing ? 'Saving...' : 'Save Changes' }}
            </button>
        </div>
    </div>
</template>