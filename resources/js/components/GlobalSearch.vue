<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import {
    FileText,
    FolderKanban,
    ListTodo,
    Loader2,
    NotebookPen,
    Search,
    X,
} from "lucide-vue-next";
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";

interface SearchResult {
    id: number;
    type: "project" | "task" | "note" | "document";
    title: string;
    subtitle: string;
    url: string;
}

const isOpen = ref(false);
const query = ref("");
const results = ref<SearchResult[]>([]);
const loading = ref(false);
const selectedIndex = ref(-1);
const inputRef = ref<HTMLInputElement | null>(null);

const typeIcon: Record<string, any> = {
    project: FolderKanban,
    task: ListTodo,
    note: NotebookPen,
    document: FileText,
};

const typeStyle: Record<string, string> = {
    project: "border border-[#D4A843]/40 bg-[#D4A843]/15 text-[#9A721C]",
    task: "border border-amber-200 bg-amber-50 text-amber-800",
    note: "border border-indigo-200 bg-indigo-50 text-indigo-700",
    document: "border border-blue-200/80 bg-blue-50 text-blue-700",
};

const typeLabel: Record<string, string> = {
    project: "Project",
    task: "Task",
    note: "Note",
    document: "Document",
};

let debounceTimer: ReturnType<typeof setTimeout> | null = null;

watch(query, (val) => {
    selectedIndex.value = -1;
    if (debounceTimer) clearTimeout(debounceTimer);

    if (val.trim().length < 2) {
        results.value = [];
        loading.value = false;
        return;
    }

    loading.value = true;
    debounceTimer = setTimeout(async () => {
        try {
            const res = await fetch(`/search?q=${encodeURIComponent(val.trim())}`, {
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            results.value = await res.json();
        } catch {
            results.value = [];
        } finally {
            loading.value = false;
        }
    }, 300);
});

async function open() {
    isOpen.value = true;
    query.value = "";
    results.value = [];
    await nextTick();
    inputRef.value?.focus();
}

function close() {
    isOpen.value = false;
    query.value = "";
    results.value = [];
    selectedIndex.value = -1;
}

function navigate(result: SearchResult) {
    close();
    router.visit(result.url);
}

function onKeydown(e: KeyboardEvent) {
    if (e.key === "ArrowDown") {
        e.preventDefault();
        selectedIndex.value = Math.min(
            selectedIndex.value + 1,
            results.value.length - 1,
        );
    } else if (e.key === "ArrowUp") {
        e.preventDefault();
        selectedIndex.value = Math.max(selectedIndex.value - 1, -1);
    } else if (e.key === "Enter" && selectedIndex.value >= 0) {
        e.preventDefault();
        navigate(results.value[selectedIndex.value]);
    } else if (e.key === "Escape") {
        close();
    }
}

function onGlobalKeydown(e: KeyboardEvent) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        isOpen.value ? close() : open();
    }
}

onMounted(() => {
    window.addEventListener("keydown", onGlobalKeydown);
});

onBeforeUnmount(() => {
    if (debounceTimer) clearTimeout(debounceTimer);
    window.removeEventListener("keydown", onGlobalKeydown);
});
</script>

<template>
    <!-- Trigger button -->
    <button
        type="button"
        @click="open"
        class="group flex h-9 w-full max-w-xs items-center gap-2 rounded-lg border border-slate-200/90 bg-white px-3 text-sm text-slate-500 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#D4A843]/80 hover:text-[#0F1F42] hover:shadow-sm active:translate-y-0 active:scale-[0.98]"
    >
        <Search class="h-3.5 w-3.5 shrink-0 text-[#B88B28] transition-transform duration-200 group-hover:scale-110" />
        <span class="hidden flex-1 text-left sm:block">Search...</span>
        <kbd
            class="hidden rounded border border-slate-200 bg-[#FBF8F1] px-1.5 py-0.5 text-[11px] font-medium text-[#0F1F42] transition-colors group-hover:border-[#D4A843]/50 sm:block"
        >
            Ctrl K
        </kbd>
    </button>

    <!-- Modal overlay -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isOpen"
                class="fixed inset-0 z-50 flex items-start justify-center px-4 pt-20"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-[#0B1730]/55 backdrop-blur-xs"
                    @click="close"
                />

                <!-- Search panel -->
                <Transition
                    appear
                    enter-active-class="transition duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
                    enter-from-class="opacity-0 -translate-y-3 scale-[0.97]"
                    enter-to-class="opacity-100 translate-y-0 scale-100"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="opacity-100 translate-y-0 scale-100"
                    leave-to-class="opacity-0 -translate-y-2 scale-[0.98]"
                >
                    <div
                        class="relative w-full max-w-lg overflow-hidden rounded-xl border border-slate-200/90 bg-white text-[#111D35] shadow-2xl shadow-[#0F1F42]/20"
                    >
                        <!-- Input -->
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-[#FBF8F1]/60 px-4 py-3">
                            <Search class="h-4 w-4 shrink-0 text-[#B88B28]" />
                            <input
                                ref="inputRef"
                                v-model="query"
                                placeholder="Search projects, tasks, notes, documents..."
                                class="flex-1 bg-transparent text-sm text-[#0F1F42] placeholder:text-slate-400 focus:outline-none"
                                @keydown="onKeydown"
                            />
                            <div class="flex items-center gap-2">
                                <Loader2
                                    v-if="loading"
                                    class="h-4 w-4 animate-spin text-[#B88B28]"
                                />
                                <button
                                    v-if="query"
                                    type="button"
                                    @click="query = ''"
                                    class="rounded p-0.5 text-slate-400 transition-colors hover:bg-slate-200/70 hover:text-[#0F1F42]"
                                >
                                    <X class="h-4 w-4" />
                                </button>
                                <kbd
                                    @click="close"
                                    class="cursor-pointer rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-medium text-slate-500 transition-colors hover:border-[#D4A843]/70 hover:text-[#0F1F42]"
                                >
                                    Esc
                                </kbd>
                            </div>
                        </div>

                        <!-- Results -->
                        <div class="max-h-80 overflow-y-auto py-2">
                            <p
                                v-if="query.trim().length < 2"
                                class="px-4 py-6 text-center text-sm text-slate-500"
                            >
                                Type at least 2 characters to search.
                            </p>

                            <p
                                v-else-if="!loading && results.length === 0"
                                class="px-4 py-6 text-center text-sm text-slate-500"
                            >
                                No results for "{{ query }}".
                            </p>

                            <button
                                v-for="(result, i) in results"
                                :key="`${result.type}-${result.id}`"
                                type="button"
                                @click="navigate(result)"
                                class="flex w-full items-center gap-3 px-4 py-2.5 text-left transition-colors"
                                :class="
                                    selectedIndex === i
                                        ? 'bg-[#0F1F42] text-[#FBF8F1]'
                                        : 'hover:bg-[#FBF8F1]'
                                "
                            >
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg"
                                    :class="
                                        selectedIndex === i
                                            ? 'border border-[#D4A843]/50 bg-[#D4A843]/20 text-[#E0B756]'
                                            : typeStyle[result.type]
                                    "
                                >
                                    <component
                                        :is="typeIcon[result.type]"
                                        class="h-4 w-4"
                                    />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-sm font-medium"
                                        :class="selectedIndex === i ? 'text-[#FBF8F1]' : 'text-[#0F1F42]'"
                                    >
                                        {{ result.title }}
                                    </p>
                                    <p
                                        class="truncate text-xs"
                                        :class="selectedIndex === i ? 'text-slate-300' : 'text-slate-500'"
                                    >
                                        {{ result.subtitle }}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        selectedIndex === i
                                            ? 'bg-[#D4A843] text-[#0F1F42]'
                                            : typeStyle[result.type]
                                    "
                                >
                                    {{ typeLabel[result.type] }}
                                </span>
                            </button>
                        </div>

                        <!-- Footer -->
                        <div class="flex items-center gap-3 border-t border-slate-100 bg-[#FBF8F1]/60 px-4 py-2 text-xs text-slate-500">
                            <span>↑↓ navigate</span>
                            <span>↵ select</span>
                            <span>Esc close</span>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>