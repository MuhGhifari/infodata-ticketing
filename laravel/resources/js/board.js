import { changeStatus } from './status-dialog';
import { toast, toastAfterReload } from './toast';

/** Drag a card to another column to change its status. */
export function initBoard() {
    const board = document.querySelector('[data-board]');
    if (!board) return;
    // `dragged` is cleared on drop; `active` lives until dragend so the faded style is always removed.
    let dragged = null;
    let active = null;

    board.addEventListener('dragstart', (e) => {
        const card = e.target.closest('.tcard');
        if (!card) return;
        dragged = card;
        active = card;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', card.dataset.ticket);
        requestAnimationFrame(() => {
            if (active === card) card.classList.add('dragging');
        });
    });
    board.addEventListener('dragend', () => {
        active = null;
        dragged = null;
        board.querySelectorAll('.tcard.dragging').forEach((c) => c.classList.remove('dragging'));
        board.querySelectorAll('.col.over').forEach((c) => c.classList.remove('over'));
    });
    board.addEventListener('dragover', (e) => {
        const col = e.target.closest('.col');
        if (!col || !dragged) return;
        e.preventDefault();
        col.classList.add('over');
    });
    board.addEventListener('dragleave', (e) => {
        const col = e.target.closest('.col');
        if (col && !col.contains(e.relatedTarget)) col.classList.remove('over');
    });
    board.addEventListener('drop', (e) => {
        const col = e.target.closest('.col');
        if (!col || !dragged) return;
        e.preventDefault();
        col.classList.remove('over');
        const card = dragged;
        dragged = null;
        if (card.closest('.col') === col) return;

        const key = col.dataset.drop;
        const isCategory = key.startsWith('cat:');
        const previous = card.parentElement;
        const next = card.nextSibling;
        col.querySelector('.col-empty')?.remove();
        col.appendChild(card);

        changeStatus({
            url: card.dataset.statusUrl,
            number: card.dataset.ticket,
            title: card.querySelector('.tt')?.textContent,
            statusId: isCategory ? '' : key,
            category: isCategory ? key.slice(4) : '',
            targetCategory: col.dataset.category,
            targetLabel: col.dataset.label,
            openSteps: Number(card.dataset.openSteps ?? 0),
            onDone: (message) => {
                toastAfterReload(message);
                window.location.reload();
            },
            onFail: (message) => {
                toast(message, 'error');
                previous.insertBefore(card, next);
            },
            onCancel: () => previous.insertBefore(card, next),
        });
    });
}
