const dialog = document.getElementById('confirm-dialog');

/**
 * Promise based replacement for window.confirm() using the page's own <dialog>.
 */
export function confirmAction({ title, message, confirmLabel = 'Confirm' }) {
    if (!dialog || typeof dialog.showModal !== 'function') {
        return Promise.resolve(window.confirm(message));
    }

    dialog.querySelector('[data-confirm-title]').textContent = title;
    dialog.querySelector('[data-confirm-message]').textContent = message;
    dialog.querySelector('[data-confirm-button]').textContent = confirmLabel;

    return new Promise((resolve) => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
        dialog.returnValue = 'cancel';
        dialog.showModal();
        dialog.querySelector('[data-confirm-button]').focus();
    });
}
