import { submitForm } from './http';

const COPY = {
    paused: { title: 'Pindahkan ke', label: 'Alasan menunggu', hint: 'SLA dijeda selama tiket berstatus ini.', quick: ['Menunggu konfirmasi dari user', 'Menunggu respons vendor', 'Menunggu jadwal maintenance window', 'Menunggu persetujuan atasan'] },
    done: { title: 'Selesaikan tiket', label: 'Catatan penyelesaian', hint: 'Jelaskan penyebab dan apa yang dilakukan, supaya bisa dipakai lagi untuk kasus serupa.', quick: [] },
    reopen: { title: 'Buka kembali tiket', label: 'Alasan dibuka kembali', hint: 'Hanya Lead Tim dan Admin yang bisa membuka kembali tiket.', quick: ['Masalah muncul lagi', 'User belum konfirmasi selesai'] },
};

/**
 * Changes a ticket's status. Tries without a reason first; when the server answers that a
 * reason or resolution is needed (422 on "reason"), opens the dialog to ask for it.
 *
 * The caller shows the messages: onDone(message) after a save, onFail(message) when the
 * server refuses, onCancel() when the user closes the dialog.
 *
 * @param {{url: string, number: string, title?: string, statusId?: string, category?: string, targetCategory: string, targetLabel: string, openSteps?: number, onDone: Function, onFail: Function, onCancel?: Function}} change
 */
export async function changeStatus(change) {
    const dialog = document.getElementById('status-dialog');
    const form = dialog.querySelector('form');
    form.action = change.url;
    form.status_id.value = change.statusId ?? '';
    form.category.value = change.category ?? '';
    form.reason.value = '';

    const result = await submitForm(form);

    if (result.ok) {
        change.onDone(result.data.message);
        return;
    }

    const errors = result.data.errors ?? {};

    if (result.status !== 422 || !errors.reason) {
        change.onFail(result.status === 403 ? 'Anda tidak punya akses untuk mengubah status tiket ini.' : (Object.values(errors)[0]?.[0] ?? 'Status tidak bisa diubah.'));
        return;
    }

    const kind = change.targetCategory === 'paused' ? 'paused' : change.targetCategory === 'done' ? 'done' : 'reopen';
    const copy = COPY[kind];
    dialog.querySelector('#sd-title').textContent = kind === 'reopen' ? copy.title : `${copy.title} (${change.targetLabel})`;
    dialog.querySelector('[data-sd-ticket]').textContent = [change.number, change.title].filter(Boolean).join(' · ');
    dialog.querySelector('[data-sd-label]').textContent = copy.label;
    dialog.querySelector('[data-sd-hint]').textContent = copy.hint;
    dialog.querySelector('[data-sd-error]').textContent = '';

    const quick = dialog.querySelector('[data-sd-quick]');
    quick.innerHTML = '';
    copy.quick.forEach((text) => {
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'chip sm';
        chip.textContent = text;
        chip.addEventListener('click', () => { form.reason.value = text; });
        quick.appendChild(chip);
    });

    const steps = dialog.querySelector('[data-sd-steps]');
    const openSteps = kind === 'done' ? Number(change.openSteps ?? 0) : 0;
    steps.hidden = openSteps === 0;
    form.complete_remaining_steps.disabled = openSteps === 0;
    dialog.querySelector('[data-sd-steps-text]').textContent = `${openSteps} langkah belum dicentang.`;

    dialog._change = change;
    dialog.showModal();
    form.reason.focus();
}

export function initStatusDialog() {
    const dialog = document.getElementById('status-dialog');
    if (!dialog) return;
    const form = dialog.querySelector('form');

    dialog.querySelectorAll('[data-dialog-close]').forEach((b) => b.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('close', () => {
        if (dialog._change && !dialog._saved) dialog._change.onCancel?.();
        dialog._change = null;
        dialog._saved = false;
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const result = await submitForm(form);
        if (result.ok) {
            dialog._saved = true;
            const change = dialog._change;
            dialog.close();
            change?.onDone(result.data.message);
        } else {
            dialog.querySelector('[data-sd-error]').textContent = Object.values(result.data.errors ?? {})[0]?.[0] ?? 'Status tidak bisa diubah.';
        }
    });
}
