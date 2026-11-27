// Keeps the tab counts and the "N mails" label honest after rows change without a reload.

function changeCount(element, delta) {
    if (!element) {
        return;
    }

    element.textContent = String(Math.max(0, Number(element.textContent) + delta));
}

export function rowsRemoved(rows) {
    rows.forEach((row) => {
        const category = row.dataset.category;

        changeCount(document.querySelector(`[data-tab-count="${category}"]`), -1);

        if (category !== 'spam') {
            changeCount(document.querySelector('[data-tab-count="all"]'), -1);
        }

        if (row.dataset.replied === '1') {
            changeCount(document.querySelector('[data-tab-count="replied"]'), -1);
        }
    });

    const total = document.querySelector('[data-mail-total]');

    if (total) {
        const remaining = Math.max(0, Number(total.dataset.mailTotal) - rows.length);
        total.dataset.mailTotal = String(remaining);
        total.textContent = `${remaining} ${remaining === 1 ? 'mail' : 'mails'}`;
    }

    if (document.querySelectorAll('.mail-row').length === 0) {
        document.getElementById('empty-after-delete')?.classList.remove('hidden');
    }
}

export function rowReplied(emailId) {
    const row = document.querySelector(`.mail-row[data-email-id="${emailId}"]`);

    if (!row || row.dataset.replied === '1') {
        return;
    }

    row.dataset.replied = '1';
    row.querySelector('[data-replied-icon]')?.classList.remove('hidden');
    changeCount(document.querySelector('[data-tab-count="replied"]'), 1);
}
