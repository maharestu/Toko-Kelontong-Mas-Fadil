

import Alpine from 'alpinejs';
import { initHeaderPopovers, initSaleDetailDrawers } from './lib/ui-globals';

window.Alpine = Alpine;

const PRINT_BODY_CLASS = 'is-printing-receipt';
let isReceiptPreparedByClick = false;

function getReceiptPrintRoot() {
    return document.getElementById('receipt-print-root');
}

function clearReceiptPrintRoot() {
    const root = getReceiptPrintRoot();
    if (root) {
        root.innerHTML = '';
    }
    document.body?.classList.remove(PRINT_BODY_CLASS);
}

function findVisibleReceiptTarget(triggerEl = null) {
    if (triggerEl instanceof Element) {
        const closestPrintable = triggerEl.closest('[data-receipt-printable]');
        if (closestPrintable) {
            return closestPrintable;
        }
    }

    const receiptModal = document.getElementById('sale-receipt-modal');
    if (receiptModal && !receiptModal.classList.contains('hidden')) {
        const printable = receiptModal.querySelector('[data-receipt-printable]');
        if (printable) {
            return printable;
        }
    }

    const openDrawer = Array.from(document.querySelectorAll('.js-sale-detail-drawer'))
        .find((drawer) => !drawer.classList.contains('hidden'));
    if (openDrawer) {
        return openDrawer.querySelector('[data-receipt-printable]');
    }

    return null;
}

function prepareReceiptForPrint(triggerEl = null) {
    const root = getReceiptPrintRoot();
    const target = findVisibleReceiptTarget(triggerEl);

    if (!root || !target) {
        return false;
    }

    const clone = target.cloneNode(true);
    clone.removeAttribute('id');
    clone.removeAttribute('onclick');
    clone.querySelectorAll('[id]').forEach((el) => el.removeAttribute('id'));
    clone.querySelectorAll('[data-receipt-ignore]').forEach((el) => el.remove());

    root.innerHTML = '';
    root.appendChild(clone);
    document.body.classList.add(PRINT_BODY_CLASS);

    return true;
}

window.printReceipt = function (triggerEl = null) {
    isReceiptPreparedByClick = prepareReceiptForPrint(triggerEl);
    window.print();
    setTimeout(() => {
        isReceiptPreparedByClick = false;
    }, 500);
};

window.addEventListener('beforeprint', () => {
    if (isReceiptPreparedByClick) {
        isReceiptPreparedByClick = false;
        return;
    }

    clearReceiptPrintRoot();
    prepareReceiptForPrint();
});

window.addEventListener('afterprint', () => {
    isReceiptPreparedByClick = false;
    clearReceiptPrintRoot();
});

function initUiGlobals() {
    initHeaderPopovers();
    initSaleDetailDrawers();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUiGlobals, { once: true });
} else {
    initUiGlobals();
}

Alpine.start();
