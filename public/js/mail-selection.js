import { request } from './http.js';
import { closeEmail, currentlyOpenEmail } from './mail-detail.js';
import { confirmAction } from './confirm-dialog.js';
import { rowsRemoved } from './mailbox-counts.js';

const selectAll = document.getElementById('select-all');
const deleteButton = document.getElementById('delete-selected');
const notice = document.getElementById('mailbox-notice');

function rowCheckboxes() {
    return [...document.querySelectorAll('[data-select-email]')];
}

function selectedIds() {
    return rowCheckboxes().filter((checkbox) => checkbox.checked).map((checkbox) => Number(checkbox.value));
}

function showNotice(message, isError = false) {
    notice.textContent = message;
    notice.classList.remove('hidden');
    notice.classList.toggle('is-error', isError);
}

function refreshToolbar() {
    const boxes = rowCheckboxes();
    const count = selectedIds().length;

    deleteButton.disabled = count === 0;
    deleteButton.textContent = count > 0 ? `Delete (${count})` : 'Delete';

    selectAll.checked = boxes.length > 0 && count === boxes.length;
    selectAll.indeterminate = count > 0 && count < boxes.length;
}

function removeRows(ids) {
    const openEmail = currentlyOpenEmail();

    const rows = ids
        .map((id) => document.querySelector(`.mail-row[data-email-id="${id}"]`))
        .filter(Boolean);

    rows.forEach((row) => row.remove());
    rowsRemoved(rows);

    if (openEmail && ids.includes(openEmail.id)) {
        closeEmail();
    }
}

if (selectAll && deleteButton) {
    selectAll.addEventListener('change', () => {
        rowCheckboxes().forEach((checkbox) => {
            checkbox.checked = selectAll.checked;
        });
        refreshToolbar();
    });

    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-select-email]')) {
            refreshToolbar();
        }
    });

    deleteButton.addEventListener('click', async () => {
        const ids = selectedIds();

        if (ids.length === 0) {
            return;
        }

        const confirmed = await confirmAction({
            title: ids.length === 1 ? 'Delete this mail?' : `Delete ${ids.length} mails?`,
            message: ids.length === 1
                ? 'It will be moved to Gmail Trash and removed from MailMind. You can still restore it from Gmail for 30 days.'
                : 'They will be moved to Gmail Trash and removed from MailMind. You can still restore them from Gmail for 30 days.',
            confirmLabel: 'Move to Trash',
        });

        if (!confirmed) {
            return;
        }

        deleteButton.disabled = true;
        deleteButton.textContent = 'Deleting...';

        try {
            const result = await request(deleteButton.dataset.deleteUrl, { method: 'POST', body: { ids } });
            removeRows([...result.deleted, ...result.not_found]);
            showNotice(result.message, result.failed.length > 0);
        } catch (error) {
            showNotice(error.message, true);
        } finally {
            refreshToolbar();
        }
    });

    refreshToolbar();
}
