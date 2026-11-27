import { request } from './http.js';

const pane = document.getElementById('mail-detail');

const parts = pane ? {
    loading: pane.querySelector('[data-detail-loading]'),
    error: pane.querySelector('[data-detail-error]'),
    content: pane.querySelector('[data-detail-content]'),
    htmlTools: pane.querySelector('[data-html-tools]'),
    frame: pane.querySelector('[data-mail-frame]'),
    text: pane.querySelector('[data-mail-text]'),
    showImages: pane.querySelector('[data-show-images]'),
    toggleText: pane.querySelector('[data-toggle-text]'),
} : null;

const priorityLabels = { high: 'High', medium: 'Medium', low: 'Low' };

let currentEmail = null;
let loadToken = 0;

function setField(name, value) {
    pane.querySelectorAll(`[data-field="${name}"]`).forEach((element) => {
        element.textContent = value ?? '';
    });
}

function showBody(email, { asText = false, withImages = false } = {}) {
    const hasHtml = Boolean(email.html_url);
    const showHtml = hasHtml && !asText;

    parts.htmlTools.classList.toggle('hidden', !hasHtml);
    parts.frame.classList.toggle('hidden', !showHtml);
    parts.text.classList.toggle('hidden', showHtml);
    parts.toggleText.textContent = showHtml ? 'Plain text' : 'Formatted';
    parts.showImages.classList.toggle('hidden', !showHtml || withImages);

    if (showHtml) {
        parts.frame.src = withImages ? `${email.html_url}?images=1` : email.html_url;
    } else {
        parts.frame.removeAttribute('src');
        parts.text.textContent = email.body_text || '(This mail has no plain text version.)';
    }
}

function render(email) {
    currentEmail = email;

    setField('subject', email.subject);
    setField('sender_name', email.sender_name || email.sender_email);
    setField('sender_email', email.sender_name ? `<${email.sender_email}>` : '');
    setField('received_at_label', email.received_at_label);
    setField('reply_to', email.reply_to);
    setField('summary', email.summary || 'No AI summary yet. It will be added on a later sync.');

    const badge = pane.querySelector('[data-field="priority"]');
    badge.className = `badge badge-${email.priority || 'none'}`;
    badge.textContent = email.priority ? `${priorityLabels[email.priority]} priority, ${email.priority_score}/100` : 'Not scored yet';

    showBody(email);

    pane.dispatchEvent(new CustomEvent('mailmind:email-loaded', { detail: email }));
}

export function currentlyOpenEmail() {
    return currentEmail;
}

export async function openEmail(detailUrl, emailId) {
    if (!pane) {
        return;
    }

    const token = ++loadToken;

    pane.classList.remove('hidden');
    document.getElementById('mailbox')?.classList.add('has-detail');
    document.body.classList.add('detail-open');
    parts.loading.classList.remove('hidden');
    parts.error.classList.add('hidden');
    parts.content.classList.add('hidden');

    document.querySelectorAll('.mail-row.is-open').forEach((row) => row.classList.remove('is-open'));
    document.querySelector(`.mail-row[data-email-id="${emailId}"]`)?.classList.add('is-open');

    try {
        const { data } = await request(detailUrl);

        if (token !== loadToken) {
            return;
        }

        render(data);
        parts.content.classList.remove('hidden');
    } catch (error) {
        if (token !== loadToken) {
            return;
        }

        parts.error.textContent = error.message;
        parts.error.classList.remove('hidden');
    } finally {
        if (token === loadToken) {
            parts.loading.classList.add('hidden');
        }
    }
}

export function closeEmail() {
    loadToken++;
    currentEmail = null;
    pane?.classList.add('hidden');
    parts?.frame.removeAttribute('src');
    document.getElementById('mailbox')?.classList.remove('has-detail');
    document.body.classList.remove('detail-open');
    document.querySelectorAll('.mail-row.is-open').forEach((row) => row.classList.remove('is-open'));
}

if (pane) {
    pane.querySelector('[data-close-detail]').addEventListener('click', closeEmail);

    parts.showImages.addEventListener('click', () => {
        if (currentEmail) {
            showBody(currentEmail, { withImages: true });
        }
    });

    parts.toggleText.addEventListener('click', () => {
        if (currentEmail) {
            showBody(currentEmail, { asText: !parts.frame.classList.contains('hidden') });
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !pane.classList.contains('hidden')) {
            closeEmail();
        }
    });
}
