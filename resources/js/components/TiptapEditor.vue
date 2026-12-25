<script setup lang="ts">
import CodeBlockLowlight from '@tiptap/extension-code-block-lowlight';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import { Table, TableCell, TableHeader, TableRow } from '@tiptap/extension-table';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import bash from 'highlight.js/lib/languages/bash';
import css from 'highlight.js/lib/languages/css';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import markdown from 'highlight.js/lib/languages/markdown';
import php from 'highlight.js/lib/languages/php';
import python from 'highlight.js/lib/languages/python';
import sql from 'highlight.js/lib/languages/sql';
import typescript from 'highlight.js/lib/languages/typescript';
import xml from 'highlight.js/lib/languages/xml';
import { createLowlight } from 'lowlight';
import {
    Bold,
    Code,
    Code2,
    Columns,
    Eraser,
    FileCode2,
    Heading1,
    Heading2,
    Heading3,
    Italic,
    Link2,
    Link2Off,
    List,
    ListOrdered,
    Minus,
    Quote,
    Redo2,
    Rows,
    Strikethrough,
    Table as TableIcon,
    Trash2,
    Underline as UnderlineIcon,
    Undo2,
} from 'lucide-vue-next';
import { onBeforeUnmount, watch } from 'vue';
import 'highlight.js/styles/github-dark.css';

const props = defineProps<{ modelValue: string }>();
const emit = defineEmits<{
    'update:modelValue': [value: string];
    save: [];
}>();

const lowlight = createLowlight();
lowlight.register({
    bash,
    css,
    javascript,
    json,
    markdown,
    php,
    python,
    sql,
    typescript,
    xml,
});

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit.configure({
            codeBlock: false,
            link: false,
        }),
        CodeBlockLowlight.configure({ lowlight }),
        Link.configure({
            openOnClick: false,
            autolink: true,
            HTMLAttributes: {
                rel: 'noopener noreferrer nofollow',
                target: '_blank',
            },
        }),
        Table.configure({ resizable: true }),
        TableRow,
        TableHeader,
        TableCell,
        Placeholder.configure({ placeholder: 'Mulai menulis draf…' }),
    ],
    editorProps: {
        attributes: {
            class: 'md tiptap-content mx-auto max-w-4xl focus:outline-none',
        },
        handleKeyDown: (_view, event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                emit('save');
                return true;
            }

            return false;
        },
    },
    onUpdate: ({ editor: e }) => emit('update:modelValue', e.getHTML()),
});

watch(
    () => props.modelValue,
    (value) => {
        if (editor.value && value !== editor.value.getHTML()) {
            editor.value.commands.setContent(value, { emitUpdate: false });
        }
    },
);

function setLink() {
    if (!editor.value) return;
    const current = editor.value.getAttributes('link').href as string | undefined;
    const url = window.prompt('URL tautan', current ?? 'https://');
    if (url === null) return;

    const trimmed = url.trim();
    if (!trimmed) {
        editor.value.chain().focus().unsetLink().run();
        return;
    }

    editor.value.chain().focus().extendMarkRange('link').setLink({ href: trimmed }).run();
}

function clearFormatting() {
    editor.value?.chain().focus().unsetAllMarks().clearNodes().run();
}

onBeforeUnmount(() => editor.value?.destroy());
</script>

<template>
    <div class="flex h-full min-h-0 flex-col bg-background">
        <!-- Toolbar -->
        <div
            v-if="editor"
            class="sticky top-0 z-10 flex shrink-0 flex-wrap items-center gap-1 border-b bg-muted/30 px-3 py-1.5 backdrop-blur-sm"
        >
            <!-- Inline marks -->
            <div class="flex items-center gap-0.5">
                <button
                    type="button"
                    title="Bold (Ctrl+B)"
                    @click="editor.chain().focus().toggleBold().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('bold') }"
                >
                    <Bold class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Italic (Ctrl+I)"
                    @click="editor.chain().focus().toggleItalic().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('italic') }"
                >
                    <Italic class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Underline"
                    @click="editor.chain().focus().toggleUnderline?.().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('underline') }"
                >
                    <UnderlineIcon class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Strikethrough"
                    @click="editor.chain().focus().toggleStrike().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('strike') }"
                >
                    <Strikethrough class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Inline code"
                    @click="editor.chain().focus().toggleCode().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('code') }"
                >
                    <Code class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Clear formatting"
                    @click="clearFormatting"
                    class="toolbar-btn"
                >
                    <Eraser class="h-3.5 w-3.5" />
                </button>
            </div>

            <span class="mx-1 h-4 w-px bg-border" />

            <!-- Headings -->
            <div class="flex items-center gap-0.5">
                <button
                    type="button"
                    title="Heading 1"
                    @click="editor.chain().focus().toggleHeading({ level: 1 }).run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('heading', { level: 1 }) }"
                >
                    <Heading1 class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Heading 2"
                    @click="editor.chain().focus().toggleHeading({ level: 2 }).run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('heading', { level: 2 }) }"
                >
                    <Heading2 class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Heading 3"
                    @click="editor.chain().focus().toggleHeading({ level: 3 }).run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('heading', { level: 3 }) }"
                >
                    <Heading3 class="h-3.5 w-3.5" />
                </button>
            </div>

            <span class="mx-1 h-4 w-px bg-border" />

            <!-- Lists & blocks -->
            <div class="flex items-center gap-0.5">
                <button
                    type="button"
                    title="Bullet list"
                    @click="editor.chain().focus().toggleBulletList().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('bulletList') }"
                >
                    <List class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Numbered list"
                    @click="editor.chain().focus().toggleOrderedList().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('orderedList') }"
                >
                    <ListOrdered class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Blockquote"
                    @click="editor.chain().focus().toggleBlockquote().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('blockquote') }"
                >
                    <Quote class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Code block"
                    @click="editor.chain().focus().toggleCodeBlock().run()"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('codeBlock') }"
                >
                    <FileCode2 class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Horizontal rule"
                    @click="editor.chain().focus().setHorizontalRule().run()"
                    class="toolbar-btn"
                >
                    <Minus class="h-3.5 w-3.5" />
                </button>
            </div>

            <span class="mx-1 h-4 w-px bg-border" />

            <!-- Link & table -->
            <div class="flex items-center gap-0.5">
                <button
                    type="button"
                    title="Insert / edit link"
                    @click="setLink"
                    class="toolbar-btn"
                    :class="{ 'is-active': editor.isActive('link') }"
                >
                    <Link2 class="h-3.5 w-3.5" />
                </button>
                <button
                    v-if="editor.isActive('link')"
                    type="button"
                    title="Remove link"
                    @click="editor.chain().focus().unsetLink().run()"
                    class="toolbar-btn"
                >
                    <Link2Off class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Insert table (3x3)"
                    @click="editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()"
                    class="toolbar-btn"
                >
                    <TableIcon class="h-3.5 w-3.5" />
                </button>

                <template v-if="editor.isActive('table')">
                    <button
                        type="button"
                        title="Add row below"
                        @click="editor.chain().focus().addRowAfter().run()"
                        class="toolbar-btn"
                    >
                        <Rows class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        title="Add column after"
                        @click="editor.chain().focus().addColumnAfter().run()"
                        class="toolbar-btn"
                    >
                        <Columns class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        title="Delete table"
                        @click="editor.chain().focus().deleteTable().run()"
                        class="toolbar-btn text-red-400 hover:bg-red-500/10 hover:text-red-300"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
                </template>
            </div>

            <!-- History -->
            <div class="ml-auto flex items-center gap-0.5">
                <button
                    type="button"
                    title="Undo (Ctrl+Z)"
                    :disabled="!editor.can().undo()"
                    @click="editor.chain().focus().undo().run()"
                    class="toolbar-btn disabled:opacity-35"
                >
                    <Undo2 class="h-3.5 w-3.5" />
                </button>
                <button
                    type="button"
                    title="Redo (Ctrl+Y)"
                    :disabled="!editor.can().redo()"
                    @click="editor.chain().focus().redo().run()"
                    class="toolbar-btn disabled:opacity-35"
                >
                    <Redo2 class="h-3.5 w-3.5" />
                </button>
                <span class="hidden items-center gap-1 pl-1.5 text-[11px] text-muted-foreground xl:inline-flex">
                    <Code2 class="h-3 w-3" />
                    Ctrl+S
                </span>
            </div>
        </div>

        <!-- Area editor -->
        <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
            <EditorContent :editor="editor" />
        </div>
    </div>
</template>

<style>
.toolbar-btn {
    display: inline-flex;
    height: 1.75rem;
    width: 1.75rem;
    align-items: center;
    justify-content: center;
    border-radius: 0.375rem;
    color: var(--muted-foreground);
    transition: background-color 120ms ease, color 120ms ease;
}

.toolbar-btn:hover:not(:disabled) {
    background-color: var(--accent);
    color: var(--foreground);
}

.toolbar-btn.is-active {
    background-color: color-mix(in srgb, var(--primary) 18%, transparent);
    color: var(--primary);
}

.tiptap-content {
    min-height: 100%;
    outline: none;
}

.tiptap-content p.is-editor-empty:first-child::before {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    color: var(--muted-foreground);
    pointer-events: none;
}

.tiptap-content blockquote {
    border-left: 3px solid color-mix(in srgb, var(--primary) 65%, transparent);
    padding-left: 0.875rem;
    color: var(--muted-foreground);
}

.tiptap-content pre {
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    padding: 0.75rem 1rem;
    overflow-x: auto;
}

.tiptap-content .tableWrapper {
    margin: 1rem 0;
    overflow-x: auto;
    border-radius: 0.5rem;
    border: 1px solid var(--border);
}

.tiptap-content table {
    width: 100%;
    border-collapse: collapse;
    overflow: hidden;
}

.tiptap-content th,
.tiptap-content td {
    position: relative;
    border: 1px solid var(--border);
    padding: 0.5rem 0.65rem;
    vertical-align: top;
}

.tiptap-content th {
    background-color: color-mix(in srgb, var(--muted) 75%, transparent);
    font-weight: 600;
}

.tiptap-content .selectedCell {
    background-color: color-mix(in srgb, var(--primary) 14%, transparent);
}

.tiptap-content .column-resize-handle {
    position: absolute;
    top: 0;
    right: -2px;
    bottom: 0;
    width: 4px;
    background-color: var(--primary);
    pointer-events: none;
}
</style>