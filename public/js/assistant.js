import { request } from './http.js';
import { openEmail } from './mail-detail.js';

const panel = document.getElementById('assistant');
const openButton = document.getElementById('open-assistant');

if (panel && openButton) {
    const log = panel.querySelector('[data-assistant-log]');
    const form = panel.querySelector('[data-assistant-form]');
    const input = form.querySelector('input[name="question"]');
    const submitButton = form.querySelector('button[type="submit"]');

    const scrollToEnd = () => {
        log.scrollTop = log.scrollHeight;
    };

    const addBubble = (text, kind) => {
        const bubble = document.createElement('div');
        bubble.className = `bubble bubble-${kind}`;
        bubble.textContent = text;
        log.append(bubble);
        scrollToEnd();

        return bubble;
    };

    const mailList = (emails) => {
        const list = document.createElement('ul');
        list.className = 'assistant-mails';

        emails.forEach((email) => {
            const item = document.createElement('li');
            const button = document.createElement('button');
            const top = document.createElement('span');
            const subject = document.createElement('span');
            const summary = document.createElement('span');

            button.type = 'button';
            const sender = document.createElement('span');
            const date = document.createElement('span');

            top.className = 'assistant-mail-top';
            sender.textContent = email.sender;
            date.textContent = email.received_at_label;
            top.append(sender);

            if (email.priority) {
                const badge = document.createElement('span');
                badge.className = `badge badge-${email.priority}`;
                badge.textContent = email.priority.charAt(0).toUpperCase() + email.priority.slice(1);
                top.append(badge);
            }

            top.append(date);

            subject.className = 'assistant-mail-subject';
            subject.textContent = email.subject;
            summary.className = 'assistant-mail-summary muted';
            summary.textContent = email.summary || '';

            button.append(top, subject, summary);
            button.addEventListener('click', () => {
                setOpen(false);
                openEmail(email.detail_url, email.id);
            });

            item.append(button);
            list.append(item);
        });

        return list;
    };

    const showAnswer = (bubble, result) => {
        bubble.classList.remove('is-loading');
        bubble.textContent = result.answer;

        if (result.emails.length > 0) {
            bubble.append(mailList(result.emails));
        }

        scrollToEnd();
    };

    const run = async (label, url, options) => {
        addBubble(label, 'question');
        const bubble = addBubble('Thinking...', 'answer');
        bubble.classList.add('is-loading');
        submitButton.disabled = true;

        try {
            showAnswer(bubble, await request(url, options));
        } catch (error) {
            bubble.classList.remove('is-loading');
            bubble.classList.add('is-error');
            bubble.textContent = error.message;
        } finally {
            submitButton.disabled = false;
        }
    };

    const backdrop = document.getElementById('assistant-backdrop');

    const setOpen = (isOpen) => {
        panel.classList.toggle('hidden', !isOpen);
        backdrop?.classList.toggle('hidden', !isOpen);
        document.body.classList.toggle('assistant-open', isOpen);
        openButton.setAttribute('aria-expanded', String(isOpen));

        if (isOpen) {
            input.focus();
        } else {
            openButton.focus();
        }
    };

    openButton.addEventListener('click', () => setOpen(panel.classList.contains('hidden')));
    panel.querySelector('[data-close-assistant]').addEventListener('click', () => setOpen(false));
    backdrop?.addEventListener('click', () => setOpen(false));

    // Capture phase so Escape closes the assistant before it reaches the detail pane.
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
            event.stopImmediatePropagation();
            setOpen(false);
        }
    }, true);

    panel.querySelectorAll('[data-chip-url]').forEach((chip) => {
        chip.addEventListener('click', () => run(chip.textContent.trim(), chip.dataset.chipUrl));
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const question = input.value.trim();

        if (question === '') {
            return;
        }

        input.value = '';
        run(question, panel.dataset.askUrl, { method: 'POST', body: { question } });
    });
}
