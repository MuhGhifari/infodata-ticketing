/** fetch wrapper: CSRF header, JSON in/out, method spoofing for PATCH/PUT/DELETE forms. */
const token = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export async function send(url, { method = 'POST', body = null, headers = {} } = {}) {
    const response = await fetch(url, {
        method,
        body,
        headers: { 'X-CSRF-TOKEN': token(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json', ...headers },
        credentials: 'same-origin',
    });
    let data = {};
    try {
        data = await response.json();
    } catch {
        data = {};
    }
    return { ok: response.ok, status: response.status, data };
}

export function submitForm(form, extra = {}) {
    const body = new FormData(form);
    Object.entries(extra).forEach(([key, value]) => body.set(key, value));
    return send(form.action, { method: 'POST', body });
}

export async function fetchHtml(url, header) {
    const response = await fetch(url, { headers: { [header]: '1', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
    return { ok: response.ok, status: response.status, html: await response.text() };
}
