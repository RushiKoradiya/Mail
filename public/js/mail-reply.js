import { request } from './http.js';
import { rowReplied } from './mailbox-counts.js';

const pane = document.getElementById('mail-detail');
const box = pane?.querySelector('[data-reply-box]');

if (box) {
    const textarea = box.querySelector('[data-reply-body]');
    const draftButton = box.querySelector('[data-reply-draft]');
    const sendButton = box.querySelector('[data-reply-send]');
    const status = box.querySelector('[data-reply-status]');
    const history = box.querySelector('[data-reply-history]');
    const historyList = box.querySelector('[data-reply-list]');

    let email = null;
    let usedAi = false;

    const setStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('hidden', message === '');
        status.classList.toggle('is-error', isError);
    };

    const refreshDraftLabel = () => {
        draftButton.textContent = textarea.value.trim() === '' ? 'Generate with AI' : 'Improve my draft';
    };

    const renderHistory = (replies) => {
        historyList.replaceChildren(...replies.map((reply) => {
            const item = document.createElement('li');
            const when = document.createElement('span');
            const body = document.createElement('p');

            when.className = 'muted';
            when.textContent = `Sent ${reply.sent_at_label}`;
            body.textContent = reply.body;
            item.append(when, body);

            return item;
        }));
        history.classList.toggle('hidden', replies.length === 0);
    };

    const setBusy = (isBusy) => {
        draftButton.disabled = isBusy;
        sendButton.disabled = isBusy;
    };

    pane.addEventListener('mailmind:email-loaded', (event) => {
        email = event.detail;
        usedAi = false;
        textarea.value = '';
        setStatus('');
        refreshDraftLabel();
        renderHistory(email.replies);
    });

    textarea.addEventListener('input', refreshDraftLabel);

    draftButton.addEventListener('click', async () => {
        if (!email) {
            return;
        }

        // Remember which mail asked, the user may open another one before the answer arrives.
        const target = email;

        setBusy(true);
        setStatus('Asking AI for a draft...');

        try {
            const result = await request(target.reply_draft_url, { method: 'POST', body: { draft: textarea.value.trim() || null } });

            if (email === target) {
                textarea.value = result.reply;
                usedAi = true;
                setStatus('Draft ready. Edit it if you like, then press Send.');
            }
        } catch (error) {
            if (email === target) {
                setStatus(error.message, true);
            }
        } finally {
            setBusy(false);
            refreshDraftLabel();
        }
    });

    sendButton.addEventListener('click', async () => {
        const body = textarea.value.trim();

        if (!email || body === '') {
            setStatus('Write something first.', true);
            return;
        }

        const target = email;

        setBusy(true);
        setStatus('Sending...');

        try {
            const result = await request(target.reply_send_url, { method: 'POST', body: { body, was_ai_generated: usedAi } });
            target.replies = [...target.replies, result.reply];
            rowReplied(target.id);

            if (email === target) {
                renderHistory(target.replies);
                textarea.value = '';
                usedAi = false;
                setStatus(result.message);
            }
        } catch (error) {
            if (email === target) {
                setStatus(error.message, true);
            }
        } finally {
            setBusy(false);
            refreshDraftLabel();
        }
    });
}
