import { send } from './http';

/** Admin → Status & alur: reorder, add and remove rows. */
function initStatusEditor() {
    const form = document.querySelector('[data-status-editor]');
    if (!form) return;
    const rows = form.querySelector('[data-rows]');
    let next = rows.querySelectorAll('[data-row]').length;

    form.addEventListener('click', (e) => {
        const move = e.target.closest('[data-move]');
        if (move) {
            const row = move.closest('tr');
            if (move.dataset.move === '-1' && row.previousElementSibling) row.previousElementSibling.before(row);
            if (move.dataset.move === '1' && row.nextElementSibling) row.nextElementSibling.after(row);
        }
        if (e.target.closest('[data-add-row]')) {
            const html = form.querySelector('template[data-new-row]').innerHTML.replaceAll('__i__', String(next++));
            rows.insertAdjacentHTML('beforeend', html);
            rows.lastElementChild.querySelector('input.input')?.select();
        }
        if (e.target.closest('[data-remove-new]')) e.target.closest('tr').remove();
    });

    form.addEventListener('change', (e) => {
        if (!e.target.matches('[data-delete]')) return;
        const row = e.target.closest('tr');
        row.classList.toggle('deleting', e.target.checked);
        const target = row.querySelector('[data-move-target]');
        if (target) target.hidden = !e.target.checked;
    });
}

/** Admin → Kode tiket: insert parts and live preview. */
function initTicketCode() {
    const form = document.querySelector('[data-code-form]');
    if (!form) return;
    const pattern = form.querySelector('[data-code-pattern]');
    const error = document.querySelector('[data-code-error]');
    let timer = null;

    const preview = () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const body = new FormData(form);
            body.delete('_method');
            const result = await send(form.dataset.previewUrl, { body });
            const codes = result.data.codes ?? {};
            document.querySelectorAll('[data-code-for]').forEach((el) => {
                el.textContent = result.ok ? codes[el.dataset.codeFor] : '—';
            });
            error.hidden = result.ok;
            error.textContent = result.ok ? '' : Object.values(result.data.errors ?? {}).flat().join(' ');
        }, 200);
    };

    form.addEventListener('input', preview);
    form.querySelectorAll('[data-token]').forEach((button) => button.addEventListener('click', () => {
        const token = `{${button.dataset.token}}`;
        const start = pattern.selectionStart ?? pattern.value.length;
        const end = pattern.selectionEnd ?? start;
        pattern.value = pattern.value.slice(0, start) + token + pattern.value.slice(end);
        pattern.focus();
        pattern.setSelectionRange(start + token.length, start + token.length);
        preview();
    }));
}

export function initAdmin() {
    initStatusEditor();
    initTicketCode();
}
