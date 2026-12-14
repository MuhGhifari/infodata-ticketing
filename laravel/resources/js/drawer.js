import { fetchHtml, submitForm } from './http';
import { enhancePickers } from './picker';
import { changeStatus } from './status-dialog';
import { toast, toastAfterReload } from './toast';

const root = () => document.getElementById('drawer-root');
let state = null;

/**
 * Opens a ticket in the side drawer (fragment from tickets.show with X-Drawer: 1) and
 * keeps the URL in sync, so the drawer is shareable and Back closes it.
 */
export async function openDrawer(url, push = true) {
    const result = await fetchHtml(url, 'X-Drawer');
    if (!result.ok) {
        window.location.href = url;
        return;
    }
    const keep = state?.url === url ? root().querySelector('.dr-b')?.scrollTop ?? 0 : 0;
    root().innerHTML = `<div class="overlay ${state ? 'still' : ''}" data-drawer-close></div><aside class="drawer ${state ? 'still' : ''}" role="dialog" aria-modal="true">${result.html}</aside>`;
    if (!state && push) {
        history.pushState({ drawer: url }, '', url);
    }
    state = { url, dirty: state?.dirty ?? false };
    wire(root().querySelector('.detail'), true);
    root().querySelector('.dr-b').scrollTop = keep;
    const flash = root().querySelector('[data-flash]')?.dataset.flash;
    if (flash) toast(flash);
}

export function closeDrawer(fromPopState = false) {
    if (!state) return;
    const { dirty } = state;
    state = null;
    root().innerHTML = '';
    if (fromPopState) {
        if (dirty) window.location.reload();
        return;
    }
    // Reload only after Back has landed on the list, or the reload would open the ticket page.
    if (dirty) window.addEventListener('popstate', () => window.location.reload(), { once: true });
    history.back();
}

/**
 * Shows the latest ticket data. In the drawer the message is shown right away; on the full
 * page it is kept until the page has reloaded, so it can still be read.
 */
async function refresh(inDrawer, message = null, kind = 'ok') {
    if (inDrawer) {
        toast(message, kind);
        state.dirty = true;
        await openDrawer(state.url, false);
    } else {
        toastAfterReload(message, kind);
        window.location.reload();
    }
}

/** Makes every form in a ticket detail (drawer or full page) save without leaving the page. */
export function wire(detail, inDrawer) {
    if (!detail) return;
    enhancePickers(detail);

    detail.querySelectorAll('form').forEach((form) => {
        if (form.matches('[data-status-form]')) return;
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const result = await submitForm(form);
            if (result.ok) {
                await refresh(inDrawer, result.data.message);
            } else {
                await refresh(inDrawer, result.status === 403 ? 'Anda tidak punya akses untuk perubahan ini.' : (Object.values(result.data.errors ?? {})[0]?.[0] ?? 'Perubahan tidak bisa disimpan.'), 'error');
            }
        });
    });

    const statusForm = detail.querySelector('[data-status-form]');
    statusForm?.addEventListener('change', (e) => {
        const select = e.target;
        const option = select.selectedOptions[0];
        changeStatus({
            url: statusForm.action,
            number: detail.dataset.ticketDetail,
            title: detail.querySelector('h2')?.textContent,
            statusId: select.value,
            targetCategory: option.dataset.category,
            targetLabel: option.textContent.trim(),
            openSteps: detail.querySelectorAll('.step:not(.done)').length,
            onDone: (message) => refresh(inDrawer, message),
            onFail: (message) => refresh(inDrawer, message, 'error'),
            onCancel: () => refresh(inDrawer),
        });
    });

    detail.querySelector('[data-drawer-close]')?.addEventListener('click', (e) => {
        if (!inDrawer) return;
        e.preventDefault();
        closeDrawer();
    });
}

export function initDrawer() {
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('a[data-drawer], tr[data-drawer], .tcard');
        if (trigger && !e.target.closest('#drawer-root') && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
            if (e.target.closest('button, input, select') && !trigger.matches('a')) return;
            e.preventDefault();
            const url = trigger.matches('.tcard') ? trigger.querySelector('a.num').href : (trigger.href ?? trigger.dataset.href);
            openDrawer(url);
            return;
        }
        if (e.target.closest('#drawer-root .overlay[data-drawer-close]')) closeDrawer();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('.tcard')) openDrawer(e.target.querySelector('a.num').href);
        if (e.key === 'Escape' && state && !document.querySelector('dialog[open]') && !document.getElementById('pick-root').innerHTML) closeDrawer();
    });

    window.addEventListener('popstate', () => {
        if (state) closeDrawer(true);
    });

    const page = document.querySelector('#view > .detail');
    if (page) wire(page, false);
}
