<section class="mail-detail hidden" id="mail-detail" aria-live="polite">
    <div class="mail-detail-toolbar">
        <button type="button" class="button button-ghost button-small" data-close-detail>Close</button>
    </div>

    <p class="muted" data-detail-loading>Loading...</p>
    <p class="flash flash-error hidden" data-detail-error></p>

    <article class="hidden" data-detail-content>
        <h2 class="mail-detail-subject" data-field="subject"></h2>
        <div class="mail-detail-meta">
            <strong data-field="sender_name"></strong>
            <span class="muted" data-field="sender_email"></span>
            <span class="muted mail-detail-date" data-field="received_at_label"></span>
        </div>

        <div class="mail-detail-summary">
            <p class="mail-detail-summary-head">
                <span>AI summary</span>
                <span class="badge" data-field="priority"></span>
            </p>
            <p data-field="summary"></p>
        </div>

        <div class="mail-body-tools hidden" data-html-tools>
            <button type="button" class="button button-ghost button-small" data-show-images>Show remote images</button>
            <button type="button" class="button button-ghost button-small" data-toggle-text>Plain text</button>
        </div>
        <iframe class="mail-frame hidden" title="Mail content" sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" data-mail-frame></iframe>
        <pre class="mail-text hidden" data-mail-text></pre>

        <section class="reply-box" data-reply-box>
            <div class="reply-history hidden" data-reply-history>
                <h3>Your replies</h3>
                <ul data-reply-list></ul>
            </div>

            <h3>Reply</h3>
            <p class="muted reply-recipient">To <span data-field="reply_to"></span></p>
            <textarea rows="7" maxlength="10000" placeholder="Write a reply, or let AI draft one for you." data-reply-body></textarea>
            <div class="reply-actions">
                <button type="button" class="button button-ghost" data-reply-draft>Generate with AI</button>
                <button type="button" class="button button-primary" data-reply-send>Send</button>
            </div>
            <p class="reply-status hidden" data-reply-status role="status"></p>
        </section>
    </article>
</section>
