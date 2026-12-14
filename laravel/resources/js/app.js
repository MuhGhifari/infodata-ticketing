import { initAdmin } from './admin';
import { initBoard } from './board';
import { initDrawer } from './drawer';
import { initModal } from './modal';
import { initNav } from './nav';
import { initPicker } from './picker';
import { initStatusDialog } from './status-dialog';
import { initToasts } from './toast';

document.addEventListener('DOMContentLoaded', () => {
    initNav();
    initPicker();
    initStatusDialog();
    initDrawer();
    initBoard();
    initModal();
    initAdmin();
    initToasts();
});
