<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { renderMarkdown } from '@/lib/markdown';
import 'highlight.js/styles/github-dark.css';

const props = withDefaults(defineProps<{ text: string; streaming?: boolean }>(), {
    streaming: false,
});

// Render markdown hanya di browser: DOMPurify memerlukan DOM
const mounted = ref(false);
onMounted(() => (mounted.value = true));

// Selama streaming: tanpa highlight (ringan). Setelah selesai: render penuh sekali.
const html = computed(() => (mounted.value ? renderMarkdown(props.text, !props.streaming) : ''));

function onClick(e: MouseEvent) {
    const btn = (e.target as HTMLElement).closest('button[data-copy]') as HTMLButtonElement | null;

    if (!btn) return;

    const code = btn.closest('.md-code')?.querySelector('code')?.textContent ?? '';

    navigator.clipboard.writeText(code).then(() => {
        const label = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(() => (btn.textContent = label), 1200);
    });
}
</script>

<template>
    <div v-if="!mounted" class="whitespace-pre-wrap text-sm">{{ text }}</div>
    <div v-else class="md" :class="{ 'md-streaming': streaming }" v-html="html" @click="onClick" />
</template>

<style>
.md {
    font-size: 0.875rem;
    line-height: 1.65;
    overflow-wrap: anywhere;
}
.md > :first-child { margin-top: 0; }
.md > :last-child { margin-bottom: 0; }

.md h1, .md h2, .md h3, .md h4 { font-weight: 650; line-height: 1.3; margin: 1.1em 0 0.45em; }
.md h1 { font-size: 1.25rem; }
.md h2 { font-size: 1.125rem; }
.md h3 { font-size: 1rem; }
.md h4 { font-size: 0.9rem; }

.md p { margin: 0.6em 0; }
.md ul, .md ol { margin: 0.6em 0; padding-left: 1.4em; }
.md ul { list-style: disc; }
.md ol { list-style: decimal; }
.md li { margin: 0.2em 0; }
.md li > ul, .md li > ol { margin: 0.2em 0; }

.md blockquote {
    margin: 0.8em 0;
    padding: 0.2em 0 0.2em 0.9em;
    border-left: 3px solid var(--primary);
    color: var(--muted-foreground);
}

.md a { color: var(--primary); text-decoration: underline; text-underline-offset: 2px; }
.md hr { border: 0; border-top: 1px solid var(--border); margin: 1em 0; }
.md strong { font-weight: 650; }

.md :not(pre) > code {
    padding: 0.1em 0.35em;
    border-radius: 0.3rem;
    font-size: 0.85em;
    background: var(--muted);
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}

.md .md-code {
    margin: 0.8em 0;
    border: 1px solid var(--border);
    border-radius: 0.6rem;
    overflow: hidden;
}
.md .md-code-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.3rem 0.75rem;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    background: var(--muted);
    color: var(--muted-foreground);
}
.md .md-code-head button {
    text-transform: none;
    letter-spacing: 0;
    cursor: pointer;
    color: inherit;
}
.md .md-code-head button:hover { color: var(--foreground); }
.md .md-code pre { margin: 0; overflow-x: auto; }
.md .md-code code.hljs {
    display: block;
    padding: 0.75rem 1rem;
    font-size: 0.8rem;
    line-height: 1.55;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}

.md .md-table { margin: 0.8em 0; overflow-x: auto; border: 1px solid var(--border); border-radius: 0.5rem; }
.md table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
.md th, .md td { padding: 0.4rem 0.7rem; border-bottom: 1px solid var(--border); text-align: left; }
.md th { background: var(--muted); font-weight: 600; }
.md tr:last-child td { border-bottom: 0; }

/* Kursor berkedip di ujung teks selama streaming */
.md-streaming > :last-child::after {
    content: '';
    display: inline-block;
    width: 0.5em;
    height: 1em;
    margin-left: 2px;
    vertical-align: text-bottom;
    background: currentColor;
    opacity: 0.6;
    animation: md-blink 1s steps(2) infinite;
}
@keyframes md-blink { 50% { opacity: 0; } }
</style>