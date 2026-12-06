import { fetchHtml } from './http';
import { enhancePickers } from './picker';

/** "Buat Tiket" opens the create form in a modal (fragment from tickets.create with X-Modal: 1). */
export function initModal() {
    document.addEventListener('click', async (e) => {
        const link = e.target.closest('a[data-modal]');
        if (link && !e.metaKey && !e.ctrlKey) {
            e.preventDefault();
            const result = await fetchHtml(link.href, 'X-Modal');
            if (!result.ok) {
                window.location.href = link.href;
                return;
            }
            const root = document.getElementById('modal-root');
            root.innerHTML = `<div class="overlay m" data-modal-close></div><div class="modal" role="dialog" aria-modal="true">${result.html}</div>`;
            initCreateForm(root);
            root.querySelector('input[name=title]')?.focus();
            return;
        }
        if (e.target.closest('#modal-root [data-modal-close]')) {
            e.preventDefault();
            closeModal();
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && document.getElementById('modal-root')?.innerHTML && !document.getElementById('pick-root').innerHTML) closeModal();
    });
    initCreateForm(document);
}

function closeModal() {
    document.getElementById('modal-root').innerHTML = '';
}

/** Team → assignee list, type → hint, priority → SLA preview. */
export function initCreateForm(root) {
    const form = root.querySelector('[data-create-form]');
    if (!form) return;
    enhancePickers(form);
    const team = form.querySelector('[data-team-select]');
    const assignee = form.querySelector('[data-assignee-select]');

    const syncAssignees = () => {
        [...assignee.options].forEach((o) => {
            if (!o.value) return;
            const other = o.dataset.team !== team.value;
            o.hidden = other;
            o.disabled = other;
        });
        if (assignee.selectedOptions[0]?.disabled) assignee.value = '';
        assignee.dispatchEvent(new Event('picker:refresh'));
    };

    form.addEventListener('change', (e) => {
        if (e.target === team) syncAssignees();
        if (e.target.name === 'type') form.querySelector('[data-type-hint]').textContent = e.target.dataset.hint;
        if (e.target.name === 'priority') {
            form.querySelector('[data-sla-preview]').innerHTML = `Batas SLA: <b>${e.target.dataset.due} WIB</b> (${e.target.dataset.target})`;
        }
    });
}
