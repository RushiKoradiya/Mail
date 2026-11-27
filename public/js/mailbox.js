import { request } from './http.js';
import { openEmail } from './mail-detail.js';
import './mail-selection.js';
import './mail-reply.js';
import './assistant.js';

const syncForm = document.getElementById('sync-form');
const syncStatus = document.getElementById('sync-status');
const reconnectBanner = document.getElementById('reconnect-banner');

function showSyncStatus(message, isError = false) {
    if (!syncStatus) {
        return;
    }

    syncStatus.textContent = message;
    syncStatus.classList.remove('hidden');
    syncStatus.classList.toggle('is-error', isError);
}

const savedSyncMessage = window.sessionStorage.getItem('mailmind:sync-message');

if (savedSyncMessage) {
    window.sessionStorage.removeItem('mailmind:sync-message');
    showSyncStatus(savedSyncMessage);
}

document.addEventListener('mailmind:reconnect-required', () => {
    reconnectBanner?.classList.remove('hidden');
});

syncForm?.addEventListener('submit', async (event) => {
    event.preventDefault();

    const button = syncForm.querySelector('button[type="submit"]');
    const range = syncForm.querySelector('select[name="range"]').value;

    button.disabled = true;
    button.classList.add('is-busy');
    button.textContent = 'Syncing...';
    showSyncStatus('Fetching mail from Gmail. This can take a little while for a large range.');

    try {
        const result = await request(syncForm.action, { method: 'POST', body: { range } });
        showSyncStatus(result.message);

        if (result.stored > 0 || result.analysed > 0) {
            window.sessionStorage.setItem('mailmind:sync-message', result.message);
            window.location.reload();
        }
    } catch (error) {
        showSyncStatus(error.message, true);
    } finally {
        button.disabled = false;
        button.classList.remove('is-busy');
        button.textContent = 'Sync';
    }
});

document.querySelectorAll('.mail-row [data-open-email]').forEach((button) => {
    button.addEventListener('click', () => {
        const row = button.closest('.mail-row');
        openEmail(row.dataset.detailUrl, row.dataset.emailId);
    });
});
