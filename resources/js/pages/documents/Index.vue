<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import {
    Check,
    ChevronDown,
    Download,
    Eye,
    File,
    FileImage,
    FileSpreadsheet,
    FileText,
    Presentation,
    Search,
    Trash2,
    Upload,
    X,
} from "lucide-vue-next";
import {
    computed,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
    type Directive,
} from "vue";

interface DocumentItem {
    id: number;
    original_name: string;
    category: string;
    size_formatted: string;
    mime_type: string;
    download_url: string;
    project_name: string;
    project_id: number;
    task_title: string | null;
    created_at: string;
}

interface ProjectOption {
    id: number;
    name: string;
}

const props = defineProps<{
    documents: DocumentItem[];
    projects: ProjectOption[];
    search: string | null;
    category: string | null;
    stats: { total: number; total_size: string };
}>();

const showForm = ref(false);
const isNavigating = ref(false);
const searchInput = ref(props.search ?? "");

const form = useForm({
    file: null as File | null,
    project_id: null as number | null,
    task_id: null as number | null,
    category: "other",
});

const categories = [
    { label: "All", value: null },
    { label: "Report", value: "report" },
    { label: "Presentation", value: "presentation" },
    { label: "Image", value: "image" },
    { label: "Spreadsheet", value: "spreadsheet" },
    { label: "Other", value: "other" },
];

const categoryIcon: Record<string, any> = {
    report: FileText,
    presentation: Presentation,
    image: FileImage,
    spreadsheet: FileSpreadsheet,
    other: File,
};

const categoryStyle: Record<string, string> = {
    report: "border border-blue-200/80 bg-blue-50 text-blue-700",
    presentation: "border border-orange-200/80 bg-orange-50 text-orange-700",
    image: "border border-emerald-200/80 bg-emerald-50 text-emerald-700",
    spreadsheet: "border border-teal-200/80 bg-teal-50 text-teal-700",
    other: "border border-slate-200 bg-slate-100 text-slate-600",
};

const fileInput = ref<HTMLInputElement | null>(null);
const isDragging = ref(false);

const openDropdown = ref<"project" | "category" | null>(null);
const uploadFormRef = ref<HTMLElement | null>(null);

const categoryOptions = [
    { label: "Report", value: "report" },
    { label: "Presentation", value: "presentation" },
    { label: "Image", value: "image" },
    { label: "Spreadsheet", value: "spreadsheet" },
    { label: "Other", value: "other" },
];

const selectedProjectLabel = computed(() => {
    const found = props.projects.find((p) => p.id === form.project_id);
    return found ? found.name : "Select project...";
});

const selectedCategoryLabel = computed(() => {
    const found = categoryOptions.find((c) => c.value === form.category);
    return found ? found.label : "Other";
});

function toggleDropdown(name: "project" | "category") {
    openDropdown.value = openDropdown.value === name ? null : name;
}

function selectProject(id: number | null) {
    form.project_id = id;
    openDropdown.value = null;
}

function selectCategory(value: string) {
    form.category = value;
    openDropdown.value = null;
}

function handleOutsideClick(e: MouseEvent) {
    if (!openDropdown.value) return;
    if (uploadFormRef.value && !uploadFormRef.value.contains(e.target as Node)) {
        openDropdown.value = null;
    }
}

function handleKeydown(e: KeyboardEvent) {
    if (e.key === "Escape") openDropdown.value = null;
}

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

        // Fallback untuk elemen yang sudah di viewport saat pindah halaman
        requestAnimationFrame(() => {
            if (!el.isConnected) return;
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                window.setTimeout(() => {
                    el.classList.add("is-visible");
                    observer?.unobserve(el);
                }, delayMs);
            }
        });
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

const unsubStart = router.on("start", (event) => {
    const targetUrl = event.detail.visit.url;
    if (targetUrl.pathname === window.location.pathname && targetUrl.hash) {
        return;
    }
    isNavigating.value = true;
});

const unsubFinish = router.on("finish", () => {
    isNavigating.value = false;
});

const unsubError = router.on("error", () => {
    isNavigating.value = false;
});

onMounted(() => {
    isNavigating.value = false;
    document.addEventListener("click", handleOutsideClick);
    document.addEventListener("keydown", handleKeydown);
});

onBeforeUnmount(() => {
    if (searchTimer) clearTimeout(searchTimer);
    observer?.disconnect();
    unsubStart();
    unsubFinish();
    unsubError();
    document.removeEventListener("click", handleOutsideClick);
    document.removeEventListener("keydown", handleKeydown);
});

function triggerFileInput() {
    fileInput.value?.click();
}

function handleDrop(e: DragEvent) {
    isDragging.value = false;
    const file = e.dataTransfer?.files?.[0];
    if (file) applyFile(file);
}

function handleFileChange(e: Event) {
    const target = e.target as HTMLInputElement;
    if (target.files?.[0]) applyFile(target.files[0]);
}

function applyFile(file: File) {
    const maxSize = 20 * 1024 * 1024; // 20MB
    if (file.size > maxSize) {
        alert(`File "${file.name}" terlalu besar. Maksimum 20MB.`);
        return;
    }

    form.file = file;
    const ext = file.name.split(".").pop()?.toLowerCase();
    if (["pdf", "doc", "docx"].includes(ext ?? "")) form.category = "report";
    else if (["ppt", "pptx"].includes(ext ?? ""))
        form.category = "presentation";
    else if (["jpg", "jpeg", "png", "gif", "webp", "svg"].includes(ext ?? ""))
        form.category = "image";
    else if (["xls", "xlsx", "csv"].includes(ext ?? ""))
        form.category = "spreadsheet";
    else form.category = "other";
}

function submit() {
    form.post("/documents", {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            openDropdown.value = null;
            showForm.value = false;
        },
    });
}

function filterCategory(value: string | null) {
    router.get(
        "/documents",
        {
            ...(searchInput.value ? { search: searchInput.value } : {}),
            ...(value ? { category: value } : {}),
        },
        { preserveState: true },
    );
}

function doSearch() {
    router.get(
        "/documents",
        {
            ...(searchInput.value ? { search: searchInput.value } : {}),
            ...(props.category ? { category: props.category } : {}),
        },
        { preserveState: true },
    );
}

function destroy(doc: DocumentItem) {
    if (confirm(`Delete "${doc.original_name}"?`)) {
        router.delete(`/documents/${doc.id}`, { preserveScroll: true });
    }
}

function formatDate(value: string): string {
    return new Date(value).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}

let searchTimer: ReturnType<typeof setTimeout> | null = null;

watch(searchInput, (value) => {
    if (searchTimer) clearTimeout(searchTimer);

    searchTimer = setTimeout(() => {
        router.get(
            "/documents",
            {
                ...(value.trim() ? { search: value.trim() } : {}),
                ...(props.category ? { category: props.category } : {}),
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 300);
});
</script>

<template>
    <Head title="Documents — StudySync" />

    <!-- Top Page Transition Bar -->
    <div
        v-if="isNavigating"
        class="fixed inset-x-0 top-0 z-[70] h-0.5 overflow-hidden bg-[#0F1F42]/30"
    >
        <div class="ss-bar-slide h-full w-1/3 bg-gradient-to-r from-transparent via-[#D4A843] to-[#E0B756]" />
    </div>

    <div class="page-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-6xl space-y-6 p-6 sm:p-8">
            <!-- Header -->
            <div v-reveal="0" class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="mb-1.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#B88B28]">
                        <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                        Manajemen File
                    </div>
                    <h1 class="font-serif text-2xl font-semibold tracking-tight text-[#0F1F42] sm:text-3xl">
                        Documents
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Manage and organize your project files.
                    </p>
                </div>

                <button
                    type="button"
                    @click="showForm = !showForm"
                    class="inline-flex items-center justify-center gap-2 rounded-md bg-[#D4A843] px-4 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                >
                    <Upload class="h-4 w-4" />
                    Upload
                </button>
            </div>

            <!-- Upload form (hanya muncul saat showForm true) -->
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div
                    v-if="showForm"
                    ref="uploadFormRef"
                    class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <h2 class="font-serif text-lg font-semibold text-[#0F1F42]">
                            Upload Document
                        </h2>
                        <button
                            type="button"
                            @click="showForm = false; openDropdown = null"
                            class="rounded-lg p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-[#0F1F42]"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <!-- File drop zone -->
                    <div
                        class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed p-8 transition-colors"
                        :class="
                            isDragging
                                ? 'border-[#D4A843] bg-[#D4A843]/10'
                                : 'border-slate-300 bg-[#FBF8F1]/60 hover:border-[#D4A843]/70 hover:bg-[#FBF8F1]'
                        "
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop"
                        @click="triggerFileInput"
                    >
                        <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-xl border border-[#D4A843]/30 bg-[#D4A843]/10 text-[#B88B28]">
                            <Upload class="h-5 w-5" />
                        </div>
                        <p class="text-sm font-medium text-[#0F1F42]">
                            {{
                                form.file
                                    ? form.file.name
                                    : "Click to upload or drag & drop"
                            }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            PDF, DOCX, PPTX, XLSX, images — max 20MB
                        </p>
                        <input
                            ref="fileInput"
                            type="file"
                            class="hidden"
                            @change="handleFileChange"
                        />
                    </div>
                    <p v-if="form.errors.file" class="text-xs text-red-600">
                        {{ form.errors.file }}
                    </p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <!-- Project dropdown -->
                        <div class="relative space-y-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                                Project *
                            </label>
                            <button
                                type="button"
                                @click="toggleDropdown('project')"
                                class="flex !h-11 w-full items-center justify-between rounded-lg border bg-white px-3.5 text-left text-sm transition-all"
                                :class="
                                    openDropdown === 'project'
                                        ? 'border-[#D4A843] ring-2 ring-[#D4A843]/30'
                                        : 'border-slate-300 hover:border-[#D4A843]/70'
                                "
                            >
                                <span
                                    class="truncate"
                                    :class="form.project_id === null ? 'text-slate-400' : 'font-medium text-[#0F1F42]'"
                                >
                                    {{ selectedProjectLabel }}
                                </span>
                                <ChevronDown
                                    class="ml-2 h-4 w-4 shrink-0 text-[#B88B28] transition-transform duration-200"
                                    :class="{ 'rotate-180': openDropdown === 'project' }"
                                />
                            </button>

                            <div
                                v-if="openDropdown === 'project'"
                                class="absolute left-0 right-0 top-[calc(100%+6px)] z-30 max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-[#0F1F42]/10"
                            >
                                <button
                                    type="button"
                                    @click="selectProject(null)"
                                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition-colors"
                                    :class="
                                        form.project_id === null
                                            ? 'bg-[#0F1F42] font-medium text-[#FBF8F1]'
                                            : 'text-slate-500 hover:bg-[#FBF8F1] hover:text-[#0F1F42]'
                                    "
                                >
                                    <span>Select project...</span>
                                    <Check v-if="form.project_id === null" class="h-4 w-4 text-[#D4A843]" />
                                </button>

                                <button
                                    v-for="p in projects"
                                    :key="p.id"
                                    type="button"
                                    @click="selectProject(p.id)"
                                    class="mt-0.5 flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition-colors"
                                    :class="
                                        form.project_id === p.id
                                            ? 'bg-[#0F1F42] font-medium text-[#FBF8F1]'
                                            : 'text-[#0F1F42] hover:bg-[#FBF8F1]'
                                    "
                                >
                                    <span class="truncate">{{ p.name }}</span>
                                    <Check v-if="form.project_id === p.id" class="h-4 w-4 shrink-0 text-[#D4A843]" />
                                </button>
                            </div>
                        </div>

                        <!-- Category dropdown -->
                        <div class="relative space-y-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                                Category
                            </label>
                            <button
                                type="button"
                                @click="toggleDropdown('category')"
                                class="flex !h-11 w-full items-center justify-between rounded-lg border bg-white px-3.5 text-left text-sm font-medium text-[#0F1F42] transition-all"
                                :class="
                                    openDropdown === 'category'
                                        ? 'border-[#D4A843] ring-2 ring-[#D4A843]/30'
                                        : 'border-slate-300 hover:border-[#D4A843]/70'
                                "
                            >
                                <span class="truncate">{{ selectedCategoryLabel }}</span>
                                <ChevronDown
                                    class="ml-2 h-4 w-4 shrink-0 text-[#B88B28] transition-transform duration-200"
                                    :class="{ 'rotate-180': openDropdown === 'category' }"
                                />
                            </button>

                            <div
                                v-if="openDropdown === 'category'"
                                class="absolute left-0 right-0 top-[calc(100%+6px)] z-30 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-[#0F1F42]/10"
                            >
                                <button
                                    v-for="c in categoryOptions"
                                    :key="c.value"
                                    type="button"
                                    @click="selectCategory(c.value)"
                                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition-colors"
                                    :class="
                                        form.category === c.value
                                            ? 'bg-[#0F1F42] font-medium text-[#FBF8F1]'
                                            : 'text-[#0F1F42] hover:bg-[#FBF8F1]'
                                    "
                                >
                                    <span>{{ c.label }}</span>
                                    <Check v-if="form.category === c.value" class="h-4 w-4 shrink-0 text-[#D4A843]" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button
                            type="button"
                            @click="showForm = false; openDropdown = null"
                            class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing || !form.file"
                            class="rounded-md bg-[#D4A843] px-4 py-2 text-sm font-semibold text-[#0F1F42] transition-colors hover:bg-[#E0B756] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ form.processing ? "Uploading..." : "Upload" }}
                        </button>
                    </div>
                </div>
            </Transition>

            <!-- Stats -->
            <div class="grid gap-4 sm:grid-cols-2">
                <div v-reveal="0" class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Total Documents
                    </p>
                    <p class="mt-2 font-serif text-3xl font-semibold text-[#0F1F42]">
                        {{ stats.total }}
                    </p>
                </div>
                <div v-reveal="80" class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Total Size
                    </p>
                    <p class="mt-2 font-serif text-3xl font-semibold text-[#0F1F42]">
                        {{ stats.total_size }}
                    </p>
                </div>
            </div>

            <!-- Search -->
            <div v-reveal="120" class="flex items-center gap-2">
                <div class="relative flex-1">
                    <Search class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchInput"
                        placeholder="Search documents..."
                        class="!h-11 w-full rounded-lg border border-slate-300 bg-white pl-10 pr-4 text-sm text-[#0F1F42] placeholder:text-slate-400 transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        @keydown.enter="doSearch"
                    />
                </div>
                <button
                    type="button"
                    @click="doSearch"
                    class="!h-11 rounded-md bg-[#0F1F42] px-5 text-sm font-semibold text-[#FBF8F1] transition-colors hover:bg-[#142548]"
                >
                    Search
                </button>
            </div>

            <!-- Category filter -->
            <div v-reveal="160" class="flex flex-wrap gap-2">
                <button
                    v-for="cat in categories"
                    :key="cat.label"
                    type="button"
                    @click="filterCategory(cat.value)"
                    class="rounded-full border px-4 py-1.5 text-sm transition-all duration-200 active:scale-95"
                    :class="
                        category === cat.value
                            ? 'border-[#D4A843] bg-[#D4A843] font-semibold text-[#0F1F42] shadow-sm'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-[#D4A843]/60 hover:text-[#0F1F42]'
                    "
                >
                    {{ cat.label }}
                </button>
            </div>

            <!-- Empty state -->
            <div
                v-if="documents.length === 0"
                v-reveal="200"
                class="rounded-xl border border-dashed border-slate-300 bg-white/70 px-6 py-12 text-center text-sm text-slate-500"
            >
                No documents found.
            </div>

            <!-- Document list -->
            <div class="space-y-2.5">
                <div
                    v-for="(doc, idx) in documents"
                    :key="doc.id"
                    v-reveal="Math.min(idx * 65, 325)"
                    class="group flex items-center gap-4 rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#D4A843]/60 hover:shadow-md"
                >
                    <!-- Icon kategori -->
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg"
                        :class="categoryStyle[doc.category] ?? categoryStyle.other"
                    >
                        <component
                            :is="categoryIcon[doc.category] ?? categoryIcon.other"
                            class="h-5 w-5"
                        />
                    </div>

                    <!-- Info -->
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-[#0F1F42]">
                            {{ doc.original_name }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ doc.project_name }}
                            <span v-if="doc.task_title">
                                · {{ doc.task_title }}
                            </span>
                            · {{ doc.size_formatted }} ·
                            {{ formatDate(doc.created_at) }}
                        </p>
                    </div>

                    <!-- Category badge -->
                    <span
                        class="hidden shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium capitalize sm:block"
                        :class="categoryStyle[doc.category] ?? categoryStyle.other"
                    >
                        {{ doc.category }}
                    </span>

                    <div class="flex shrink-0 items-center gap-1">
                        <Link
                            :href="`/documents/${doc.id}/preview`"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-[#D4A843]/15 hover:text-[#0F1F42]"
                            title="Preview"
                        >
                            <Eye class="h-4 w-4" />
                        </Link>
                        <a
                            :href="doc.download_url"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-[#D4A843]/15 hover:text-[#0F1F42]"
                            title="Download"
                        >
                            <Download class="h-4 w-4" />
                        </a>
                        <button
                            type="button"
                            @click="destroy(doc)"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
                            title="Delete"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes ssPageEnter {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes ssBarSlide {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(350%);
    }
}

.page-enter {
    animation: ssPageEnter 0.38s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.ss-bar-slide {
    animation: ssBarSlide 0.9s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}

.reveal-item {
    opacity: 0;
    transform: translateY(14px);
    transition:
        opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--stagger-delay, 0ms);
}

.reveal-item.is-visible {
    opacity: 1;
    transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
    .page-enter,
    .ss-bar-slide,
    .reveal-item {
        animation: none !important;
        transition: none !important;
        opacity: 1 !important;
        transform: none !important;
    }
}
</style>