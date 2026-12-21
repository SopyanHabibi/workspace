<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import {
    ArrowLeft,
    Download,
    File,
    FileImage,
    FileSpreadsheet,
    FileText,
    Presentation,
} from "lucide-vue-next";
import { onMounted, ref } from "vue";

interface DocumentDetail {
    id: number;
    original_name: string;
    category: string;
    size_formatted: string;
    mime_type: string;
    download_url: string;
    preview_url: string;
    project_name: string;
    task_title: string | null;
    created_at: string;
    previewable: boolean;
    preview_type:
        | "pdf"
        | "image"
        | "text"
        | "spreadsheet"
        | "presentation"
        | "unsupported";
}

interface SheetData {
    name: string;
    rows: string[][];
    truncated_rows: boolean;
    truncated_cols: boolean;
}

interface SlideData {
    number: number;
    title: string | null;
    paragraphs: string[];
    notes: string | null;
}

const props = defineProps<{ document: DocumentDetail }>();

const textContent = ref("");
const loadingText = ref(false);
const sheets = ref<SheetData[]>([]);
const slides = ref<SlideData[]>([]);
const meta = ref({ moreSheets: false, totalSlides: 0, truncatedSlides: false });
const activeSheet = ref(0);
const activeSlide = ref(0);
const dataLoading = ref(false);
const dataError = ref("");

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

const unsupportedExtensions: Record<string, string> = {
    "application/vnd.openxmlformats-officedocument.wordprocessingml.document":
        "DOCX",
    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet": "XLSX",
    "application/vnd.openxmlformats-officedocument.presentationml.presentation":
        "PPTX",
    "application/zip": "ZIP",
    "application/x-rar-compressed": "RAR",
};

function formatDate(value: string): string {
    return new Date(value).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
}

function colLetter(index: number): string {
    let n = index + 1;
    let out = "";

    while (n > 0) {
        const r = (n - 1) % 26;
        out = String.fromCharCode(65 + r) + out;
        n = Math.floor((n - 1) / 26);
    }

    return out;
}

async function loadStructured() {
    dataLoading.value = true;

    try {
        const res = await fetch(
            `/documents/${props.document.id}/preview-data`,
            {
                headers: { Accept: "application/json" },
            },
        );
        const json = await res.json();

        if (!res.ok) {
            dataError.value = json.error ?? "Preview failed.";
            return;
        }

        if (json.type === "spreadsheet") {
            sheets.value = json.sheets;
            meta.value.moreSheets = json.more_sheets;
        } else {
            slides.value = json.slides;
            meta.value.totalSlides = json.total;
            meta.value.truncatedSlides = json.truncated;
        }
    } catch {
        dataError.value = "Could not load the preview.";
    } finally {
        dataLoading.value = false;
    }
}

onMounted(async () => {
    if (["spreadsheet", "presentation"].includes(props.document.preview_type)) {
        loadStructured();
        try {
            const res = await fetch(props.document.preview_url);
            textContent.value = await res.text();
        } catch {
            textContent.value = "Failed to load file content.";
        } finally {
            loadingText.value = false;
        }
    }
});
</script>

<template>
    <Head :title="`Preview — ${document.original_name}`" />

    <div class="initial-load-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-5xl space-y-5 p-6 sm:p-8">
            <!-- Header -->
            <div class="flex items-center justify-between gap-4">
                <Link
                    href="/documents"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-[#0F1F42]"
                >
                    <ArrowLeft class="h-4 w-4 text-[#B88B28]" />
                    Back to Documents
                </Link>

                <a
                    :href="document.download_url"
                    class="inline-flex items-center gap-2 rounded-md bg-[#D4A843] px-4 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                >
                    <Download class="h-4 w-4" />
                    Download
                </a>
            </div>

            <!-- File info card -->
            <div
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm"
            >
                <div class="flex items-center gap-4">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl"
                        :class="
                            categoryStyle[document.category] ??
                            categoryStyle.other
                        "
                    >
                        <component
                            :is="
                                categoryIcon[document.category] ??
                                categoryIcon.other
                            "
                            class="h-6 w-6"
                        />
                    </div>

                    <div class="min-w-0 flex-1">
                        <h1
                            class="truncate font-serif text-lg font-semibold text-[#0F1F42] sm:text-xl"
                        >
                            {{ document.original_name }}
                        </h1>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ document.project_name }}
                            <span v-if="document.task_title">
                                · {{ document.task_title }}</span
                            >
                            · {{ document.size_formatted }} ·
                            {{ formatDate(document.created_at) }}
                        </p>
                    </div>

                    <span
                        class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                        :class="
                            categoryStyle[document.category] ??
                            categoryStyle.other
                        "
                    >
                        {{ document.category }}
                    </span>
                </div>
            </div>

            <!-- Preview area -->
            <div
                class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm"
            >
                <!-- PDF -->
                <template v-if="document.preview_type === 'pdf'">
                    <div
                        class="flex items-center gap-2 border-b border-slate-100 bg-[#FBF8F1]/60 px-4 py-2.5"
                    >
                        <FileText class="h-4 w-4 text-[#B88B28]" />
                        <span
                            class="text-xs font-semibold uppercase tracking-wider text-slate-600"
                        >
                            PDF Document
                        </span>
                    </div>
                    <iframe
                        :src="document.preview_url"
                        class="w-full bg-white"
                        style="height: 75vh"
                        frameborder="0"
                    />
                </template>

                <!-- Image -->
                <template v-else-if="document.preview_type === 'image'">
                    <div
                        class="flex items-center gap-2 border-b border-slate-100 bg-[#FBF8F1]/60 px-4 py-2.5"
                    >
                        <FileImage class="h-4 w-4 text-[#B88B28]" />
                        <span
                            class="text-xs font-semibold uppercase tracking-wider text-slate-600"
                        >
                            Image
                        </span>
                    </div>
                    <div
                        class="flex items-center justify-center bg-[#FBF8F1]/40 p-6"
                        style="min-height: 400px"
                    >
                        <img
                            :src="document.preview_url"
                            :alt="document.original_name"
                            class="max-h-[70vh] max-w-full rounded-lg border border-slate-200/80 object-contain shadow-md"
                        />
                    </div>
                </template>

                <!-- Text -->
                <template v-else-if="document.preview_type === 'text'">
                    <div
                        class="flex items-center gap-2 border-b border-slate-100 bg-[#FBF8F1]/60 px-4 py-2.5"
                    >
                        <FileText class="h-4 w-4 text-[#B88B28]" />
                        <span
                            class="text-xs font-semibold uppercase tracking-wider text-slate-600"
                        >
                            Text File
                        </span>
                    </div>
                    <div class="p-6" style="min-height: 400px">
                        <p v-if="loadingText" class="text-sm text-slate-500">
                            Loading...
                        </p>
                        <pre
                            v-else
                            class="whitespace-pre-wrap font-mono text-sm leading-relaxed text-[#0F1F42]"
                            >{{ textContent }}</pre
                        >
                    </div>
                </template>

                <!-- Spreadsheet -->
                <template v-else-if="document.preview_type === 'spreadsheet'">
                    <div class="flex items-center gap-2 border-b px-4 py-2">
                        <FileSpreadsheet
                            class="h-4 w-4 text-muted-foreground"
                        />
                        <span class="text-sm text-muted-foreground">
                            Spreadsheet preview · values only, formatting and
                            charts are not shown
                        </span>
                    </div>

                    <div class="p-4" style="min-height: 300px">
                        <p
                            v-if="dataLoading"
                            class="text-sm text-muted-foreground"
                        >
                            Loading...
                        </p>
                        <p v-else-if="dataError" class="text-sm text-red-400">
                            {{ dataError }} Download the file to open it.
                        </p>

                        <template v-else-if="sheets.length">
                            <div class="mb-3 flex flex-wrap gap-1">
                                <button
                                    v-for="(s, i) in sheets"
                                    :key="i"
                                    @click="activeSheet = i"
                                    class="rounded-md border px-3 py-1 text-xs transition-colors"
                                    :class="
                                        i === activeSheet
                                            ? 'border-primary bg-primary/10 font-medium text-primary'
                                            : 'hover:bg-accent'
                                    "
                                >
                                    {{ s.name }}
                                </button>
                            </div>

                            <div
                                class="max-h-[65vh] overflow-auto rounded-lg border"
                            >
                                <table
                                    class="w-max min-w-full border-collapse text-xs"
                                >
                                    <thead class="sticky top-0 bg-muted">
                                        <tr>
                                            <th
                                                class="w-10 border px-2 py-1"
                                            ></th>
                                            <th
                                                v-for="(_, c) in sheets[
                                                    activeSheet
                                                ].rows[0] ?? []"
                                                :key="c"
                                                class="border px-2 py-1 font-medium text-muted-foreground"
                                            >
                                                {{ colLetter(c) }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="(row, r) in sheets[
                                                activeSheet
                                            ].rows"
                                            :key="r"
                                        >
                                            <td
                                                class="border bg-muted px-2 py-1 text-center text-muted-foreground"
                                            >
                                                {{ r + 1 }}
                                            </td>
                                            <td
                                                v-for="(cell, c) in row"
                                                :key="c"
                                                class="max-w-xs truncate border px-2 py-1"
                                                :title="cell"
                                            >
                                                {{ cell }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <p
                                v-if="
                                    sheets[activeSheet].truncated_rows ||
                                    sheets[activeSheet].truncated_cols
                                "
                                class="mt-2 text-xs text-muted-foreground"
                            >
                                Showing the first 200 rows and 30 columns.
                                Download the file to see everything.
                            </p>
                            <p
                                v-if="meta.moreSheets"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Only the first 5 sheets are shown.
                            </p>
                        </template>

                        <p v-else class="text-sm text-muted-foreground">
                            This file has no data to show.
                        </p>
                    </div>
                </template>

                <!-- Presentation -->
                <template v-else-if="document.preview_type === 'presentation'">
                    <div class="flex items-center gap-2 border-b px-4 py-2">
                        <Presentation class="h-4 w-4 text-muted-foreground" />
                        <span class="text-sm text-muted-foreground">
                            Presentation preview · text only, layouts, images
                            and animations are not shown
                        </span>
                    </div>

                    <div class="p-4" style="min-height: 300px">
                        <p
                            v-if="dataLoading"
                            class="text-sm text-muted-foreground"
                        >
                            Loading...
                        </p>
                        <p v-else-if="dataError" class="text-sm text-red-400">
                            {{ dataError }} Download the file to open it.
                        </p>

                        <div
                            v-else-if="slides.length"
                            class="mx-auto max-w-3xl space-y-3"
                        >
                            <div class="flex items-center justify-between">
                                <button
                                    @click="
                                        activeSlide = Math.max(
                                            0,
                                            activeSlide - 1,
                                        )
                                    "
                                    :disabled="activeSlide === 0"
                                    class="rounded-lg border p-1.5 hover:bg-accent disabled:opacity-40"
                                    aria-label="Previous slide"
                                >
                                    <ChevronLeft class="h-4 w-4" />
                                </button>
                                <span class="text-sm text-muted-foreground"
                                    >Slide {{ activeSlide + 1 }} /
                                    {{ slides.length }}</span
                                >
                                <button
                                    @click="
                                        activeSlide = Math.min(
                                            slides.length - 1,
                                            activeSlide + 1,
                                        )
                                    "
                                    :disabled="
                                        activeSlide === slides.length - 1
                                    "
                                    class="rounded-lg border p-1.5 hover:bg-accent disabled:opacity-40"
                                    aria-label="Next slide"
                                >
                                    <ChevronRight class="h-4 w-4" />
                                </button>
                            </div>

                            <div
                                class="max-h-[60vh] min-h-72 space-y-3 overflow-y-auto rounded-xl border bg-background p-8 shadow-sm"
                            >
                                <h2 class="text-2xl font-bold">
                                    {{
                                        slides[activeSlide].title ??
                                        "Untitled slide"
                                    }}
                                </h2>
                                <ul
                                    v-if="slides[activeSlide].paragraphs.length"
                                    class="list-disc space-y-1.5 pl-5 text-sm"
                                >
                                    <li
                                        v-for="(p, i) in slides[activeSlide]
                                            .paragraphs"
                                        :key="i"
                                    >
                                        {{ p }}
                                    </li>
                                </ul>
                                <p v-else class="text-sm text-muted-foreground">
                                    No text on this slide.
                                </p>
                            </div>

                            <div
                                v-if="slides[activeSlide].notes"
                                class="rounded-lg border bg-muted/40 p-3"
                            >
                                <p
                                    class="text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                                >
                                    Speaker notes
                                </p>
                                <p
                                    class="mt-1 whitespace-pre-wrap text-sm text-muted-foreground"
                                >
                                    {{ slides[activeSlide].notes }}
                                </p>
                            </div>

                            <div class="flex gap-2 overflow-x-auto pb-1">
                                <button
                                    v-for="(s, i) in slides"
                                    :key="s.number"
                                    @click="activeSlide = i"
                                    class="w-32 shrink-0 rounded-lg border p-2 text-left text-xs transition-colors"
                                    :class="
                                        i === activeSlide
                                            ? 'border-primary bg-primary/10'
                                            : 'hover:bg-accent'
                                    "
                                >
                                    <span class="text-muted-foreground">{{
                                        s.number
                                    }}</span>
                                    <span
                                        class="line-clamp-2 block font-medium"
                                        >{{ s.title ?? "(no title)" }}</span
                                    >
                                </button>
                            </div>

                            <p
                                v-if="meta.truncatedSlides"
                                class="text-xs text-muted-foreground"
                            >
                                Showing the first 80 of
                                {{ meta.totalSlides }} slides.
                            </p>
                        </div>

                        <p v-else class="text-sm text-muted-foreground">
                            This file has no slides to show.
                        </p>
                    </div>
                </template>

                <!-- Unsupported -->
                <template v-else>
                    <div
                        class="flex flex-col items-center justify-center gap-4 p-12"
                        style="min-height: 300px"
                    >
                        <div
                            class="flex h-16 w-16 items-center justify-center rounded-2xl"
                            :class="
                                categoryStyle[document.category] ??
                                categoryStyle.other
                            "
                        >
                            <component
                                :is="
                                    categoryIcon[document.category] ??
                                    categoryIcon.other
                                "
                                class="h-8 w-8"
                            />
                        </div>
                        <div class="max-w-md text-center">
                            <p
                                class="font-serif text-lg font-semibold text-[#0F1F42]"
                            >
                                Preview not available for
                                {{
                                    unsupportedExtensions[document.mime_type] ??
                                    document.mime_type
                                }}
                            </p>
                            <p class="mt-1.5 text-sm text-slate-500">
                                This file type cannot be previewed in the
                                browser. Download it to open with the
                                appropriate application.
                            </p>
                        </div>
                        <a
                            :href="document.download_url"
                            class="inline-flex items-center gap-2 rounded-md bg-[#D4A843] px-5 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                        >
                            <Download class="h-4 w-4" />
                            Download File
                        </a>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
