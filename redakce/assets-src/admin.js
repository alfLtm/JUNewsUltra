import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Sortable from 'sortablejs';
import Chart from 'chart.js/auto';
import bold from '@tabler/icons/outline/bold.svg';
import italic from '@tabler/icons/outline/italic.svg';
import strike from '@tabler/icons/outline/strikethrough.svg';
import h2 from '@tabler/icons/outline/h-2.svg';
import h3 from '@tabler/icons/outline/h-3.svg';
import list from '@tabler/icons/outline/list.svg';
import numbers from '@tabler/icons/outline/list-numbers.svg';
import quote from '@tabler/icons/outline/blockquote.svg';
import linkIcon from '@tabler/icons/outline/link.svg';
import photo from '@tabler/icons/outline/photo-plus.svg';
import undo from '@tabler/icons/outline/arrow-back-up.svg';
import redo from '@tabler/icons/outline/arrow-forward-up.svg';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const el = (tag, props = {}) => Object.assign(document.createElement(tag), props);
const { base, csrf } = document.body.dataset;

/* ---------- Messages and dialogs ---------- */

function toast(message, error = false) {
    const box = el('div', { className: error ? 'toast error' : 'toast' });
    box.setAttribute('role', error ? 'alert' : 'status');
    box.append($(error ? '#icon-error' : '#icon-check').content.cloneNode(true), el('span', { textContent: message }));
    // An open modal dialog sits above the page, so the message has to live inside it to be seen.
    const dialog = $$('dialog[open]').pop();
    let holder = $('.toasts');
    if (dialog) holder = $('.toasts', dialog) || dialog.appendChild(el('div', { className: 'toasts' }));
    holder.append(box);
    setTimeout(() => box.remove(), error ? 9000 : 4000);
}
$$('.toasts .toast').forEach((box) => setTimeout(() => box.remove(), 4000));

function ask(title, text, { note = false, yes = 'Potvrdit' } = {}) {
    const dialog = $('[data-confirm-dialog]');
    $('[data-confirm-title]', dialog).textContent = title;
    const body = $('[data-confirm-text]', dialog);
    body.textContent = text || '';
    let input = null;
    if (note) {
        input = el('textarea', { rows: 3, placeholder: 'Co je potřeba upravit? (uvidí autor)' });
        input.setAttribute('aria-label', 'Poznámka pro autora');
        body.append(input);
    }
    $('[data-confirm-yes]', dialog).textContent = yes;
    dialog.returnValue = '';
    dialog.showModal();
    return new Promise((resolve) => dialog.addEventListener('close', () => resolve(dialog.returnValue === 'yes' ? { note: input?.value ?? '' } : null), { once: true }));
}

async function request(url, data) {
    const response = await fetch(url, { method: 'POST', body: data, headers: { 'X-Requested-With': 'fetch' } });
    const json = await response.json().catch(() => ({ error: 'Server neodpověděl správně. Zkuste to znovu.' }));
    if (!response.ok || json.error) throw new Error(json.error || 'Akce se nezdařila.');
    return json;
}

/* ---------- Forms ---------- */

let dirty = false;
let beforeSubmit = () => {};

// Every admin POST form goes through here: confirmation, busy state, errors without losing input.
document.addEventListener('submit', async (event) => {
    const form = event.target;
    const button = event.submitter;
    if (form.method !== 'post' || form.hasAttribute('data-native')) return;
    event.preventDefault();

    const data = new FormData(form, button);
    if (button?.dataset.confirm || button?.hasAttribute('data-note')) {
        const answer = await ask(
            button.dataset.confirm || button.textContent.trim(),
            button.dataset.confirmText,
            { note: button.hasAttribute('data-note'), yes: button.textContent.trim() },
        );
        if (!answer) return;
        if (answer.note) data.set('note', answer.note);
    }
    button?.setAttribute('aria-busy', 'true');
    try {
        const { redirect } = await request(form.getAttribute('action') || location.href, data);
        beforeSubmit(form);
        dirty = false;
        // Same address with only a hash would not reload.
        const target = new URL(redirect, location.href);
        if (target.pathname === location.pathname && target.search === location.search) location.reload();
        else location.assign(target);
    } catch (error) {
        toast(error.message, true);
        button?.removeAttribute('aria-busy');
    }
});

/* ---------- Text editor ---------- */

function initEditor(box) {
    const source = $('textarea', box);
    const readonly = box.hasAttribute('data-readonly');
    const holder = el('div');
    const toolbar = el('div', { className: 'toolbar' });
    toolbar.setAttribute('role', 'toolbar');
    toolbar.setAttribute('aria-label', 'Formátování');
    const editor = new Editor({
        element: holder,
        editable: !readonly,
        extensions: [StarterKit.configure({ link: { openOnClick: false } }), Image],
        content: source.value,
        editorProps: { attributes: { 'aria-label': 'Text', role: 'textbox' } },
        onUpdate: () => {
            source.value = editor.isEmpty ? '' : editor.getHTML();
            source.dispatchEvent(new Event('input', { bubbles: true }));
        },
    });

    const chain = () => editor.chain().focus();
    const insertImage = () => {
        const picker = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp' });
        picker.onchange = async () => {
            const alt = prompt('Popište obrázek pro nevidomé čtenáře:') ?? '';
            try {
                const { url } = await upload(picker.files[0], alt);
                chain().setImage({ src: url, alt }).run();
            } catch (error) {
                toast(error.message, true);
            }
        };
        picker.click();
    };
    const editLink = () => {
        const url = prompt('Adresa odkazu (prázdné = zrušit)', editor.getAttributes('link').href || 'https://');
        if (url === null) return;
        url ? chain().extendMarkRange('link').setLink({ href: url }).run() : chain().unsetLink().run();
    };
    const buttons = [
        [h2, 'Nadpis', () => chain().toggleHeading({ level: 2 }).run(), 'heading', { level: 2 }],
        [h3, 'Menší nadpis', () => chain().toggleHeading({ level: 3 }).run(), 'heading', { level: 3 }],
        null,
        [bold, 'Tučné (Ctrl+B)', () => chain().toggleBold().run(), 'bold'],
        [italic, 'Kurzíva (Ctrl+I)', () => chain().toggleItalic().run(), 'italic'],
        [strike, 'Přeškrtnuté', () => chain().toggleStrike().run(), 'strike'],
        [linkIcon, 'Odkaz', editLink, 'link'],
        null,
        [list, 'Odrážky', () => chain().toggleBulletList().run(), 'bulletList'],
        [numbers, 'Číslovaný seznam', () => chain().toggleOrderedList().run(), 'orderedList'],
        [quote, 'Citace', () => chain().toggleBlockquote().run(), 'blockquote'],
        [photo, 'Vložit obrázek', insertImage],
        null,
        [undo, 'Zpět (Ctrl+Z)', () => chain().undo().run()],
        [redo, 'Znovu', () => chain().redo().run()],
    ];
    for (const item of buttons) {
        if (!item) { toolbar.append(el('i')); continue; }
        const [svg, label, action, mark, attrs] = item;
        const button = el('button', { type: 'button', className: 'btn', title: label, innerHTML: svg });
        button.firstElementChild.setAttribute('class', 'icon');
        button.setAttribute('aria-label', label);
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

function upload(file, alt = '') {
    const data = new FormData();
    data.set('_csrf', csrf);
    data.set('file', file);
    data.set('alt', alt);
    return request(base + '/admin/upload', data);
}

const box = $('[data-editor]');
const editor = box && initEditor(box);

/* ---------- Editing page ---------- */

const form = $('[data-editor-form]');
if (form) {
    const field = (name) => form.elements[name];
    const writable = !box?.hasAttribute('data-readonly');
    const state = $('[data-save-state]');

    const slugLabel = $('[data-slug]');
    const slugify = (text) => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 80);
    const refresh = () => {
        const perex = field('perex');
        $('[data-counter="perex"]').textContent = `${perex.value.length} / ${perex.maxLength}`;
        if (!slugLabel.hasAttribute('data-fixed')) slugLabel.textContent = slugLabel.dataset.prefix + slugify(field('title').value);
    };
    refresh();
    field('title').addEventListener('keydown', (event) => {
        if (event.key === 'Enter') { event.preventDefault(); editor?.commands.focus('start'); }
    });

    const key = 'draft:' + form.dataset.draft;
    const kept = ['title', 'perex', 'body'];
    const changed = () => {
        dirty = true;
        state.textContent = '● Neuložené změny';
        state.classList.add('dirty');
        refresh();
        try { localStorage.setItem(key, JSON.stringify(Object.fromEntries(kept.map((n) => [n, field(n).value])))); } catch { /* storage full or blocked */ }
    };
    if (writable) {
        // Fields outside the <form> element point to it with form="", so listen on the document.
        for (const type of ['input', 'change']) {
            document.addEventListener(type, (event) => { if (event.target.form === form || box.contains(event.target)) changed(); });
        }
        const saved = localStorage.getItem(key);
        if (saved) {
            const offer = $('[data-draft-offer]');
            offer.hidden = false;
            $('[data-draft-restore]', offer).onclick = () => {
                const data = JSON.parse(saved);
                kept.forEach((name) => { field(name).value = data[name]; });
                editor.commands.setContent(data.body);
                offer.hidden = true;
                changed();
            };
            $('[data-draft-discard]', offer).onclick = () => { localStorage.removeItem(key); offer.hidden = true; };
        }
        beforeSubmit = (submitted) => { if (submitted === form) localStorage.removeItem(key); };
        window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
        document.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                const save = $('[data-save]');
                if (save) form.requestSubmit(save);
            }
        });
    }

    $$('[data-days]').forEach((button) => button.addEventListener('click', () => {
        const from = field('publish_at').value ? new Date(field('publish_at').value) : new Date();
        from.setDate(from.getDate() + Number(button.dataset.days));
        const pad = (n) => String(n).padStart(2, '0');
        field('unpublish_at').value = `${from.getFullYear()}-${pad(from.getMonth() + 1)}-${pad(from.getDate())}T23:59`;
        changed();
    }));

    // Cover image
    const preview = $('[data-image-preview]');
    const clear = $('[data-image-clear]');
    const setImage = (id) => {
        field('image_id').value = id;
        preview.hidden = clear.hidden = !id;
        if (id) preview.src = `${base}/soubor/${id}`;
        changed();
    };
    clear.onclick = () => setImage(0);
    const picker = $('#image-picker');
    picker.addEventListener('change', async (event) => {
        if (event.target.name === 'pick') { setImage(event.target.value); picker.close(); }
        if (event.target.matches('[data-picker-upload]') && event.target.files[0]) {
            try {
                const { id, url } = await upload(event.target.files[0]);
                const label = el('label');
                label.append(el('input', { type: 'radio', name: 'pick', value: id, checked: true }), el('img', { src: url, alt: event.target.files[0].name }));
                $('[data-picker]', picker).prepend(label);
                setImage(id);
                picker.close();
                toast('Obrázek nahrán a vybrán.');
            } catch (error) {
                toast(error.message, true);
            }
        }
    });

    // Attachments waiting to be saved
    const input = $('input[name="files[]"]');
    input?.addEventListener('change', () => {
        $('[data-new-files]').replaceChildren(...[...input.files].map((file) => {
            const item = el('li');
            item.append(el('span', { className: 'name', textContent: file.name }), el('span', { className: 'badge info', textContent: 'po uložení' }));
            return item;
        }));
    });

    if (form.dataset.lock) {
        setInterval(async () => {
            try {
                const data = new FormData();
                data.set('_csrf', csrf);
                const { lockedBy } = await request(`${base}/admin/polozka/${form.dataset.lock}/zamek`, data);
                const warning = $('[data-lock-warning]');
                warning.hidden = !lockedBy;
                $('[data-lock-name]', warning).textContent = lockedBy ?? '';
            } catch { /* the next tick tries again */ }
        }, 45000);
    }
}

/* ---------- Media library ---------- */

const uploader = $('[data-auto-upload]');
uploader?.addEventListener('change', async () => {
    const files = [...uploader.files];
    const zone = uploader.closest('[data-dropzone]');
    zone.setAttribute('aria-busy', 'true');
    let done = 0;
    for (const file of files) {
        $('strong', zone).textContent = `Nahrávám ${done + 1} z ${files.length}…`;
        const data = new FormData($('[data-upload-form]'));
        data.set('file', file);
        try {
            await request(location.pathname, data);
            done++;
        } catch (error) {
            toast(`${file.name}: ${error.message}`, true);
        }
    }
    // Leave errors on screen; reload straight away when everything went through.
    setTimeout(() => location.reload(), done === files.length ? 0 : 4000);
});

const detail = $('#media-detail');
$$('[data-media]').forEach((tile) => tile.addEventListener('click', () => {
    const { id, url, name, alt, info, image } = tile.dataset;
    $('[data-media-name]', detail).textContent = name;
    $('[data-media-info]', detail).textContent = info;
    const preview = $('[data-media-preview]', detail);
    preview.hidden = image !== '1';
    preview.src = image === '1' ? url : '';
    preview.alt = alt;
    $('[data-media-open]', detail).href = url;
    $('[data-media-edit]', detail).action = `${base}/admin/media/${id}`;
    $('[data-media-edit] [name=alt]', detail).value = alt;
    $('[data-media-delete]', detail)?.setAttribute('action', `${base}/admin/media/${id}/smazat`);
    $('[data-copy]', detail).onclick = async () => {
        await navigator.clipboard.writeText(new URL(url, location.href).href);
        toast('Odkaz zkopírován.');
    };
    detail.showModal();
}));

/* ---------- Shell ---------- */

document.addEventListener('click', (event) => {
    const target = event.target;
    const opener = target.closest('[data-open]');
    if (opener) document.getElementById(opener.dataset.open).showModal();
    if (target.closest('[data-close]')) target.closest('dialog').close();
    if (target.closest('[data-nav-toggle]')) document.body.classList.toggle('nav-open');
    // Dropdowns close when clicking elsewhere or after choosing an item.
    $$('details.dropdown[open]').forEach((d) => { if (!d.contains(target) || target.closest('.pop button, .pop a')) d.open = false; });
    const row = target.closest('tr[data-href]');
    if (row && !target.closest('a, button, input')) location.assign(row.dataset.href);
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.body.classList.remove('nav-open');
        $$('details.dropdown[open]').forEach((d) => { d.open = false; });
    }
    if (event.key === '/' && !event.target.closest('input, textarea, select, [contenteditable=true]')) {
        event.preventDefault();
        $('[data-global-search]')?.focus();
    }
});

$('[data-theme-toggle]')?.addEventListener('click', () => {
    const root = document.documentElement;
    const dark = root.dataset.theme ? root.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
    root.dataset.theme = dark ? 'light' : 'dark';
    try { localStorage.setItem('theme', root.dataset.theme); } catch { /* not persisted */ }
});

$('[data-show-code]')?.addEventListener('click', (event) => {
    $('[data-code]').hidden = false;
    $('[data-code] input').focus();
    event.target.hidden = true;
});

$$('[data-tabs]').forEach((tabs) => tabs.addEventListener('click', (event) => {
    const tab = event.target.closest('[data-tab]');
    if (!tab) return;
    $$('[data-tab]', tabs).forEach((t) => t.setAttribute('aria-selected', t === tab));
    $$('[data-panel]', tabs).forEach((p) => { p.hidden = p.dataset.panel !== tab.dataset.tab; });
}));

$$('[data-dropzone]').forEach((zone) => {
    for (const type of ['dragover', 'dragleave', 'drop']) zone.addEventListener(type, () => zone.classList.toggle('over', type === 'dragover'));
});

$('[data-back]')?.addEventListener('click', (event) => {
    event.preventDefault();
    history.back();
});

const sortable = $('[data-sortable]');
if (sortable) {
    Sortable.create(sortable, {
        handle: '.drag',
        onEnd: async () => {
            const data = new FormData();
            data.set('_csrf', csrf);
            data.set('order', $$(':scope > li', sortable).map((li) => li.dataset.id).join(','));
            try {
                await request(location.pathname, data);
                toast('Pořadí uloženo.');
            } catch (error) {
                toast(error.message, true);
            }
        },
    });
}

const canvas = $('[data-chart]');
if (canvas) {
    const series = JSON.parse(canvas.dataset.chart);
    const color = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    Chart.defaults.color = color('--muted');
    new Chart(canvas, {
        type: 'bar',
        data: { labels: Object.keys(series), datasets: [{ label: 'Zobrazení', data: Object.values(series), backgroundColor: color('--accent'), borderRadius: 4 }] },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 8, maxRotation: 0 } }, y: { beginAtZero: true, border: { display: false }, grid: { color: color('--line') }, ticks: { precision: 0 } } },
        },
    });
}

/* ---------- Word diff between an old revision and the current text ---------- */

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
$$('[data-diff]').forEach((node) => {
    node.closest('details').addEventListener('toggle', () => {
        if (node.childNodes.length) return;
        for (const [tag, text] of diff(node.dataset.old, node.dataset.new)) {
            node.append(tag ? el(tag, { textContent: text }) : text);
        }
    });
});
