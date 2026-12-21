<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Download,
    File,
    FileImage,
    FileSpreadsheet,
    FileText,
    Presentation,
} from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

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
    preview_type: 'pdf' | 'image' | 'text' | 'unsupported';
}

const props = defineProps<{ document: DocumentDetail }>();

const textContent = ref('');
const loadingText = ref(false);

const categoryIcon: Record<string, any> = {
    report: FileText,
    presentation: Presentation,
    image: FileImage,
    spreadsheet: FileSpreadsheet,
    other: File,
};

const categoryStyle: Record<string, string> = {
    report: 'border border-blue-200/80 bg-blue-50 text-blue-700',
    presentation: 'border border-orange-200/80 bg-orange-50 text-orange-700',
    image: 'border border-emerald-200/80 bg-emerald-50 text-emerald-700',
    spreadsheet: 'border border-teal-200/80 bg-teal-50 text-teal-700',
    other: 'border border-slate-200 bg-slate-100 text-slate-600',
};

const unsupportedExtensions: Record<string, string> = {
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'DOCX',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'XLSX',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation': 'PPTX',
    'application/zip': 'ZIP',
    'application/x-rar-compressed': 'RAR',
};

function formatDate(value: string): string {
    return new Date(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

onMounted(async () => {
    if (props.document.preview_type === 'text') {
        loadingText.value = true;
        try {
            const res = await fetch(props.document.preview_url);
            textContent.value = await res.text();
        } catch {
            textContent.value = 'Failed to load file content.';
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
            <div class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="flex items-center gap-4">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl"
                        :class="categoryStyle[document.category] ?? categoryStyle.other"
                    >
                        <component
                            :is="categoryIcon[document.category] ?? categoryIcon.other"
                            class="h-6 w-6"
                        />
                    </div>

                    <div class="min-w-0 flex-1">
                        <h1 class="truncate font-serif text-lg font-semibold text-[#0F1F42] sm:text-xl">
                            {{ document.original_name }}
                        </h1>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ document.project_name }}
                            <span v-if="document.task_title"> · {{ document.task_title }}</span>
                            · {{ document.size_formatted }}
                            · {{ formatDate(document.created_at) }}
                        </p>
                    </div>

                    <span
                        class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                        :class="categoryStyle[document.category] ?? categoryStyle.other"
                    >
                        {{ document.category }}
                    </span>
                </div>
            </div>

            <!-- Preview area -->
            <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                <!-- PDF -->
                <template v-if="document.preview_type === 'pdf'">
                    <div class="flex items-center gap-2 border-b border-slate-100 bg-[#FBF8F1]/60 px-4 py-2.5">
                        <FileText class="h-4 w-4 text-[#B88B28]" />
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            PDF Document
                        </span>
                    </div>
                    <iframe
                        :src="document.preview_url"
                        class="w-full bg-white"
                        style="height: 75vh;"
                        frameborder="0"
                    />
                </template>

                <!-- Image -->
                <template v-else-if="document.preview_type === 'image'">
                    <div class="flex items-center gap-2 border-b border-slate-100 bg-[#FBF8F1]/60 px-4 py-2.5">
                        <FileImage class="h-4 w-4 text-[#B88B28]" />
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Image
                        </span>
                    </div>
                    <div
                        class="flex items-center justify-center bg-[#FBF8F1]/40 p-6"
                        style="min-height: 400px;"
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
                    <div class="flex items-center gap-2 border-b border-slate-100 bg-[#FBF8F1]/60 px-4 py-2.5">
                        <FileText class="h-4 w-4 text-[#B88B28]" />
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Text File
                        </span>
                    </div>
                    <div class="p-6" style="min-height: 400px;">
                        <p v-if="loadingText" class="text-sm text-slate-500">
                            Loading...
                        </p>
                        <pre
                            v-else
                            class="whitespace-pre-wrap font-mono text-sm leading-relaxed text-[#0F1F42]"
                        >{{ textContent }}</pre>
                    </div>
                </template>

                <!-- Unsupported -->
                <template v-else>
                    <div
                        class="flex flex-col items-center justify-center gap-4 p-12"
                        style="min-height: 300px;"
                    >
                        <div
                            class="flex h-16 w-16 items-center justify-center rounded-2xl"
                            :class="categoryStyle[document.category] ?? categoryStyle.other"
                        >
                            <component
                                :is="categoryIcon[document.category] ?? categoryIcon.other"
                                class="h-8 w-8"
                            />
                        </div>
                        <div class="max-w-md text-center">
                            <p class="font-serif text-lg font-semibold text-[#0F1F42]">
                                Preview not available for
                                {{ unsupportedExtensions[document.mime_type] ?? document.mime_type }}
                            </p>
                            <p class="mt-1.5 text-sm text-slate-500">
                                This file type cannot be previewed in the browser.
                                Download it to open with the appropriate application.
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