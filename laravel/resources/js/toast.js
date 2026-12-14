const checkIcon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

export function toast(message) {
    if (!message) return;
    const root = document.getElementById('toast-root');
    if (!root) return;
    const el = document.createElement('div');
    el.className = 'toast';
    el.innerHTML = checkIcon;
    const text = document.createElement('span');
    text.textContent = message;
    el.appendChild(text);
    root.appendChild(el);
    fade(el);
}

function fade(el) {
    setTimeout(() => el.classList.add('out'), 2600);
    setTimeout(() => el.remove(), 3000);
}

/** Server-rendered flash toasts fade out like JS ones. */
export function initToasts() {
    document.querySelectorAll('#toast-root .toast').forEach(fade);
}
