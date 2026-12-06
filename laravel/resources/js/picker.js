/**
 * Turns <select data-picker="Label"> into the mockup's searchable picker (a bottom sheet on
 * phones). The real <select> stays in the form, so everything still works without JS.
 */
const COLORS = ['#7C3AED', '#0E7490', '#B45309', '#15803D', '#BE185D', '#1D4ED8', '#4D7C0F', '#9333EA', '#0F766E', '#C2410C', '#475569', '#A21CAF', '#0369A1', '#B91C1C', '#4338CA', '#334155'];
const svg = (paths, size = 15, stroke = 2) => `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${stroke}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
const ICON = {
    down: '<path d="m6 9 6 6 6-6"/>',
    check: '<path d="M20 6 9 17l-5-5"/>',
    x: '<path d="M18 6 6 18M6 6l12 12"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
};
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const isMobile = () => matchMedia('(max-width:900px)').matches;

function avatar(id, name, size) {
    if (!id) return `<span class="av empty" style="width:${size}px;height:${size}px">${svg(ICON.user, Math.round(size * 0.5))}</span>`;
    const initials = name.split(' ').filter(Boolean).slice(0, 2).map((w) => w[0]).join('');
    return `<span class="av" style="width:${size}px;height:${size}px;background:${COLORS[Number(id) % COLORS.length]};font-size:${Math.round(size * 0.4)}px">${esc(initials)}</span>`;
}

function optionIcon(option, size) {
    if (option.dataset.color) return `<span class="dotc" style="background:${option.dataset.color}"></span>`;
    if ('avatar' in option.dataset || (option.value === '' && option.closest('select').querySelector('[data-avatar]'))) {
        return avatar(option.dataset.avatar, option.textContent.trim(), size);
    }
    return '';
}

function render(select, button) {
    const option = select.selectedOptions[0];
    const muted = option && option.value === '' ? ' muted' : '';
    button.querySelector('.pv').innerHTML = option ? `${optionIcon(option, 22)}<span class="t${muted}">${esc(option.textContent.trim())}</span>` : '';
}

let open = null;

function close() {
    if (!open) return;
    open.button.setAttribute('aria-expanded', 'false');
    const { button } = open;
    open = null;
    document.getElementById('pick-root').innerHTML = '';
    if (!isMobile()) button.focus();
}

function show(select, button) {
    close();
    const title = select.dataset.picker;
    const options = [...select.options].filter((o) => !o.hidden && !o.disabled);
    const root = document.getElementById('pick-root');
    root.innerHTML = `<div class="pk-ov"></div>
        <div class="pk" role="dialog" aria-label="${esc(title)}">
            <div class="pk-h"><span>${esc(title)}</span><button type="button" class="iconbtn" data-pk-close aria-label="Tutup">${svg(ICON.x, 18)}</button></div>
            ${'search' in select.dataset ? `<div class="pk-q">${svg(ICON.search)}<input type="search" placeholder="Cari ${esc(title.toLowerCase())}…" autocomplete="off" aria-label="Cari"></div>` : ''}
            <ul class="pk-l" role="listbox">${options.map((o, i) => `<li><button type="button" class="pk-o" role="option" data-i="${i}" data-s="${esc((o.textContent + ' ' + (o.dataset.sub ?? '')).toLowerCase())}" aria-selected="${o.selected}">${optionIcon(o, 26)}<span class="ol">${esc(o.textContent.trim())}${o.dataset.sub ? `<small>${esc(o.dataset.sub)}</small>` : ''}</span><span class="ck">${svg(ICON.check, 16, 2.6)}</span></button></li>`).join('')}</ul>
            <div class="pk-empty" hidden>Tidak ada yang cocok</div>
        </div>`;
    open = { select, button, options };
    button.setAttribute('aria-expanded', 'true');
    const pk = root.querySelector('.pk');
    const query = root.querySelector('.pk-q input');

    root.querySelector('.pk-ov').addEventListener('click', close);
    root.querySelector('[data-pk-close]').addEventListener('click', close);
    root.querySelectorAll('.pk-o').forEach((el) => el.addEventListener('click', () => pick(Number(el.dataset.i))));
    query?.addEventListener('input', () => filter(query.value));

    if (!isMobile()) {
        const r = button.getBoundingClientRect();
        const width = Math.max(r.width, 240);
        const below = innerHeight - r.bottom - 12;
        const above = r.top - 12;
        const up = below < 260 && above > below;
        Object.assign(pk.style, {
            left: `${Math.min(r.left, innerWidth - width - 8)}px`,
            width: `${width}px`,
            maxHeight: `${Math.min(360, up ? above : below)}px`,
            top: up ? 'auto' : `${r.bottom + 6}px`,
            bottom: up ? `${innerHeight - r.top + 6}px` : 'auto',
        });
        (query ?? pk.querySelector('.pk-o[aria-selected=true]') ?? pk.querySelector('.pk-o'))?.focus();
    }
    pk.querySelector('.pk-o[aria-selected=true]')?.scrollIntoView({ block: 'nearest' });
}

function filter(q) {
    q = q.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('.pk-o').forEach((o) => {
        const ok = !q || o.dataset.s.includes(q);
        o.parentElement.hidden = !ok;
        o.classList.remove('act');
        shown += ok ? 1 : 0;
    });
    document.querySelector('.pk-empty').hidden = shown > 0;
    [...document.querySelectorAll('.pk-o')].find((o) => !o.parentElement.hidden)?.classList.add('act');
}

function pick(index) {
    const { select, button, options } = open;
    const option = options[index];
    close();
    if (option.selected) return;
    select.value = option.value;
    render(select, button);
    select.dispatchEvent(new Event('change', { bubbles: true }));
}

function onKey(e) {
    if (!open) return;
    const visible = [...document.querySelectorAll('.pk-o')].filter((o) => !o.parentElement.hidden);
    const query = document.querySelector('.pk-q input');
    if (e.key === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        close();
    } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        let i = visible.findIndex((o) => o.classList.contains('act') || o === document.activeElement);
        i = e.key === 'ArrowDown' ? Math.min(visible.length - 1, i + 1) : Math.max(0, i - 1);
        visible.forEach((o) => o.classList.remove('act'));
        visible[i]?.classList.add('act');
        if (document.activeElement !== query) visible[i]?.focus();
        visible[i]?.scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter' && document.activeElement === query) {
        e.preventDefault();
        (visible.find((o) => o.classList.contains('act')) ?? visible[0])?.click();
    }
}

export function enhancePickers(root = document) {
    root.querySelectorAll('select[data-picker]:not([data-enhanced])').forEach((select) => {
        select.dataset.enhanced = '1';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'input pickbtn';
        button.setAttribute('aria-haspopup', 'listbox');
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-label', select.dataset.picker);
        button.disabled = select.disabled;
        button.innerHTML = `<span class="pv"></span>${svg(ICON.down)}`;
        select.hidden = true;
        select.after(button);
        render(select, button);
        button.addEventListener('click', () => show(select, button));
        select.addEventListener('picker:refresh', () => render(select, button));
    });
}

export function initPicker() {
    enhancePickers();
    document.addEventListener('keydown', onKey, true);
}
