const icons = {
    ok: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
    error: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>',
};

const PENDING_KEY = 'pending-toast';

/**
 * Shows a short message. kind "ok" has a green check, kind "error" a red warning icon.
 */
export function toast(message, kind = 'ok') {
    if (!message) return;
    const root = document.getElementById('toast-root');
    if (!root) return;
    const el = document.createElement('div');
    el.className = kind === 'error' ? 'toast error' : 'toast';
    el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    el.innerHTML = icons[kind] ?? icons.ok;
    const text = document.createElement('span');
    text.textContent = message;
    el.appendChild(text);
    root.appendChild(el);
    fade(el, kind);
}

/**
 * Keeps a message for the next page load, so it is not lost when the page reloads right away.
 */
export function toastAfterReload(message, kind = 'ok') {
    if (!message) return;
    try {
        sessionStorage.setItem(PENDING_KEY, JSON.stringify({ message, kind }));
    } catch {
        // Storage blocked: the message is skipped, the page still reloads.
    }
}

function fade(el, kind = 'ok') {
    const shown = kind === 'error' ? 5000 : 2600;
    setTimeout(() => el.classList.add('out'), shown);
    setTimeout(() => el.remove(), shown + 400);
}

/** Server-rendered flash toasts fade out like JS ones; a message kept before a reload is shown now. */
export function initToasts() {
    document.querySelectorAll('#toast-root .toast').forEach((el) => fade(el, el.classList.contains('error') ? 'error' : 'ok'));
    try {
        const pending = JSON.parse(sessionStorage.getItem(PENDING_KEY) ?? 'null');
        sessionStorage.removeItem(PENDING_KEY);
        if (pending?.message) toast(pending.message, pending.kind);
    } catch {
        // Nothing kept.
    }
}
