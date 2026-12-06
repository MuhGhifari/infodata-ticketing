/** Mobile sidebar, team search in "Papan Tim", "/" to search, clickable table rows, auto-submit. */
export function initNav() {
    const side = document.getElementById('side');
    const scrim = document.querySelector('.scrim');
    const toggle = (on) => {
        side?.classList.toggle('open', on);
        scrim?.classList.toggle('on', on);
    };
    document.querySelector('[data-side-open]')?.addEventListener('click', () => toggle(true));
    scrim?.addEventListener('click', () => toggle(false));

    const search = document.querySelector('[data-nav-search]');
    search?.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase();
        let shown = 0;
        document.querySelectorAll('.sub-nav a[data-n]').forEach((a) => {
            const ok = !q || a.dataset.n.includes(q);
            a.style.display = ok ? '' : 'none';
            shown += ok ? 1 : 0;
        });
        const empty = document.querySelector('.nav-empty');
        if (empty) empty.hidden = shown > 0;
    });
    search?.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        [...document.querySelectorAll('.sub-nav a[data-n]')].find((a) => a.style.display !== 'none')?.click();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement?.tagName ?? '')) {
            e.preventDefault();
            document.getElementById('q')?.focus();
        }
    });

    document.addEventListener('change', (e) => {
        const el = e.target;
        if (el.matches('[data-navigate]')) {
            window.location.href = el.value;
        } else if (el.matches('[data-autosubmit]') && el.form && !el.closest('[data-status-form]')) {
            el.form.requestSubmit();
        } else if (el.matches('[data-submit-on-change]') && el.form) {
            el.form.requestSubmit();
        }
    });

    document.querySelectorAll('[data-filter-toggle]').forEach((button) => button.addEventListener('click', () => {
        const panel = button.closest('form')?.querySelector('.filters');
        const open = !panel?.classList.contains('open');
        panel?.classList.toggle('open', open);
        button.setAttribute('aria-expanded', String(open));
    }));

    document.addEventListener('click', (e) => {
        const row = e.target.closest('tr[data-href]');
        if (row && !e.target.closest('a,button,input,select,textarea,form') && !row.hasAttribute('data-drawer')) {
            window.location.href = row.dataset.href;
        }
        const pw = e.target.closest('[data-toggle-password]');
        if (pw) {
            const input = pw.previousElementSibling;
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    });

    document.querySelectorAll('[data-uppercase]').forEach((input) => input.addEventListener('input', () => {
        const at = input.selectionStart;
        input.value = input.value.toUpperCase();
        input.setSelectionRange(at, at);
    }));
}
