import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Sortable from 'sortablejs';
import Chart from 'chart.js/auto';

const { base, csrf } = document.body.dataset;

const post = async (path, data = new FormData()) => {
    data.set('_csrf', csrf);
    const response = await fetch(base + path, { method: 'POST', body: data });
    if (!response.ok || !response.headers.get('content-type')?.includes('json')) {
        throw new Error('Server požadavek odmítl.');
    }
    return response.json();
};

function initEditor(box) {
    const source = box.querySelector('textarea');
    const readonly = box.hasAttribute('data-readonly');
    const holder = document.createElement('div');
    const toolbar = document.createElement('div');
    toolbar.className = 'toolbar';
    toolbar.setAttribute('role', 'toolbar');
    const editor = new Editor({
        element: holder,
        editable: !readonly,
        extensions: [StarterKit.configure({ link: { openOnClick: false } }), Image],
        content: source.value,
        editorProps: { attributes: { 'aria-label': 'Text' } },
        onUpdate: () => {
            source.value = editor.getHTML();
            source.dispatchEvent(new Event('input', { bubbles: true }));
        },
    });

    const chain = () => editor.chain().focus();
    const buttons = [
        ['Tučné', () => chain().toggleBold().run(), 'bold'],
        ['Kurzíva', () => chain().toggleItalic().run(), 'italic'],
        ['Nadpis 2', () => chain().toggleHeading({ level: 2 }).run(), 'heading', { level: 2 }],
        ['Nadpis 3', () => chain().toggleHeading({ level: 3 }).run(), 'heading', { level: 3 }],
        ['Odrážky', () => chain().toggleBulletList().run(), 'bulletList'],
        ['Číslování', () => chain().toggleOrderedList().run(), 'orderedList'],
        ['Citace', () => chain().toggleBlockquote().run(), 'blockquote'],
        ['Odkaz', () => {
            const url = prompt('Adresa odkazu (prázdné = zrušit)', editor.getAttributes('link').href || 'https://');
            if (url === null) return;
            url ? chain().extendMarkRange('link').setLink({ href: url }).run() : chain().unsetLink().run();
        }, 'link'],
        ['Obrázek', () => {
            const picker = Object.assign(document.createElement('input'), { type: 'file', accept: 'image/jpeg,image/png,image/webp' });
            picker.onchange = async () => {
                const alt = prompt('Popište obrázek pro nevidomé čtenáře:') ?? '';
                const data = new FormData();
                data.set('file', picker.files[0]);
                data.set('alt', alt);
                try {
                    const { url } = await post('/admin/upload', data);
                    chain().setImage({ src: url, alt }).run();
                } catch (error) {
                    alert(error.message);
                }
            };
            picker.click();
        }],
        ['Zpět', () => chain().undo().run()],
        ['Znovu', () => chain().redo().run()],
    ];
    for (const [label, action, mark, attrs] of buttons) {
        const button = Object.assign(document.createElement('button'), { type: 'button', textContent: label, className: 'btn btn-sm' });
        // Keeping focus in the text avoids losing the first keystrokes after a click.
        button.onmousedown = (event) => event.preventDefault();
        button.onclick = action;
        if (mark) editor.on('transaction', () => button.setAttribute('aria-pressed', editor.isActive(mark, attrs)));
        toolbar.append(button);
    }
    source.hidden = true;
    box.append(...(readonly ? [holder] : [toolbar, holder]));
    return editor;
}

const box = document.querySelector('[data-editor]');
const editor = box && initEditor(box);

// Unsaved work is kept in the browser, so a crash or expired session does not lose it.
const form = document.querySelector('[data-editor-form]');
if (form && !form.querySelector('fieldset').disabled) {
    const key = 'draft:' + form.dataset.draft;
    const fields = ['title', 'perex', 'body'];
    const saved = localStorage.getItem(key);
    if (saved) {
        const offer = form.querySelector('[data-draft-offer]');
        offer.hidden = false;
        offer.querySelector('[data-draft-restore]').onclick = () => {
            const data = JSON.parse(saved);
            fields.forEach((name) => { form.elements[name].value = data[name]; });
            editor?.commands.setContent(data.body);
            offer.hidden = true;
        };
    }
    let dirty = false;
    form.addEventListener('input', () => {
        dirty = true;
        localStorage.setItem(key, JSON.stringify(Object.fromEntries(fields.map((n) => [n, form.elements[n].value]))));
    });
    // The key contains the version, so after a successful save the old draft is simply never offered again.
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
}

if (form?.dataset.lock) {
    setInterval(async () => {
        try {
            const { lockedBy } = await post(`/admin/polozka/${form.dataset.lock}/zamek`);
            const warning = document.querySelector('[data-lock-warning]');
            warning.hidden = !lockedBy;
            warning.querySelector('[data-lock-name]').textContent = lockedBy ?? '';
        } catch { /* the next tick tries again */ }
    }, 45000);
}

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !confirm(message)) event.preventDefault();
});

document.querySelector('[data-back]')?.addEventListener('click', (event) => {
    event.preventDefault();
    history.back();
});

const list = document.querySelector('[data-sortable]');
if (list) {
    Sortable.create(list, {
        handle: '.drag',
        onSort: () => { document.querySelector('[data-order-form] [name=order]').value = [...list.children].map((el) => el.dataset.id).join(','); },
    });
}

const canvas = document.querySelector('[data-chart]');
if (canvas) {
    const series = JSON.parse(canvas.dataset.chart);
    new Chart(canvas, {
        type: 'bar',
        data: { labels: Object.keys(series), datasets: [{ label: 'Zobrazení', data: Object.values(series), backgroundColor: '#206bc4' }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    });
}

// Word-level diff (longest common subsequence) between an old revision and the current text.
function diff(a, b) {
    const x = a.split(/(\s+)/).slice(0, 4000);
    const y = b.split(/(\s+)/).slice(0, 4000);
    const table = Array.from({ length: x.length + 1 }, () => new Uint16Array(y.length + 1));
    for (let i = x.length - 1; i >= 0; i--) {
        for (let j = y.length - 1; j >= 0; j--) {
            table[i][j] = x[i] === y[j] ? table[i + 1][j + 1] + 1 : Math.max(table[i + 1][j], table[i][j + 1]);
        }
    }
    const out = [];
    let i = 0;
    let j = 0;
    while (i < x.length || j < y.length) {
        if (i < x.length && j < y.length && x[i] === y[j]) { out.push([null, x[i]]); i++; j++; }
        else if (j >= y.length || (i < x.length && table[i + 1][j] >= table[i][j + 1])) out.push(['del', x[i++]]);
        else out.push(['ins', y[j++]]);
    }
    return out;
}
document.querySelectorAll('[data-diff]').forEach((el) => {
    el.closest('details').addEventListener('toggle', () => {
        if (el.childNodes.length) return;
        for (const [tag, text] of diff(el.dataset.old, el.dataset.new)) {
            el.append(tag ? Object.assign(document.createElement(tag), { textContent: text }) : text);
        }
    });
});
