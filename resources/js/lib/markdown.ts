import DOMPurify from 'dompurify';
import hljs from 'highlight.js/lib/core';
import bash from 'highlight.js/lib/languages/bash';
import css from 'highlight.js/lib/languages/css';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import markdown from 'highlight.js/lib/languages/markdown';
import php from 'highlight.js/lib/languages/php';
import python from 'highlight.js/lib/languages/python';
import sql from 'highlight.js/lib/languages/sql';
import typescript from 'highlight.js/lib/languages/typescript';
import xml from 'highlight.js/lib/languages/xml'; // juga melayani html dan vue
import MarkdownIt from 'markdown-it';

hljs.registerLanguage('bash', bash);
hljs.registerLanguage('css', css);
hljs.registerLanguage('javascript', javascript);
hljs.registerLanguage('json', json);
hljs.registerLanguage('markdown', markdown);
hljs.registerLanguage('php', php);
hljs.registerLanguage('python', python);
hljs.registerLanguage('sql', sql);
hljs.registerLanguage('typescript', typescript);
hljs.registerLanguage('xml', xml);

function createRenderer(highlight: boolean): ReturnType<typeof MarkdownIt> {
    // html: false -> tag HTML mentah dari AI di-escape, bukan dijalankan
    const md = new MarkdownIt({ html: false, linkify: true, breaks: true });

    md.renderer.rules.fence = (tokens, idx) => {
        const token = tokens[idx];
        const lang = (token.info || '').trim().split(/\s+/)[0].toLowerCase();

        const body =
            highlight && lang && hljs.getLanguage(lang)
                ? hljs.highlight(token.content, { language: lang, ignoreIllegals: true }).value
                : md.utils.escapeHtml(token.content);

        return (
            '<div class="md-code">' +
            `<div class="md-code-head"><span>${md.utils.escapeHtml(lang || 'text')}</span>` +
            '<button type="button" data-copy>Copy</button></div>' +
            `<pre><code class="hljs">${body}</code></pre></div>`
        );
    };

    // Tabel dibungkus supaya bisa digeser horizontal di layar sempit
    md.renderer.rules.table_open = () => '<div class="md-table"><table>';
    md.renderer.rules.table_close = () => '</table></div>';

    return md;
}

// Dua renderer: yang cepat (tanpa highlight) dipakai saat teks masih mengalir
const fastRenderer = createRenderer(false);
const fullRenderer = createRenderer(true);

// DOMPurify butuh DOM, jadi hanya aktif di browser (bukan saat SSR)
if (typeof window !== 'undefined') {
    DOMPurify.addHook('afterSanitizeAttributes', (node) => {
        if (node.tagName === 'A') {
            node.setAttribute('target', '_blank');
            node.setAttribute('rel', 'noopener noreferrer');
        }
    });
}

export function renderMarkdown(text: string, highlight = true): string {
    const html = (highlight ? fullRenderer : fastRenderer).render(text);

    return DOMPurify.sanitize(html);
}

// Konversi sekali pakai: markdown mentah (dari AI) -> HTML polos untuk mengisi TipTap.
// Beda dari renderMarkdown(): tidak ada pembungkus UI (tombol copy, dsb), supaya
// TipTap bisa mem-parsing <pre><code class="language-xxx"> apa adanya.
const importRenderer = new MarkdownIt({ html: false, linkify: true, breaks: true });

export function markdownToEditorHtml(text: string): string {
    return DOMPurify.sanitize(importRenderer.render(text));
}