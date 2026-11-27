---
name: gmail-integration
description: Rules for MailMind's Google OAuth 2.0 flow, token storage and refresh, Gmail sync (date ranges, 200 cap, dedupe), MIME parsing, category mapping, trash and threaded replies. Use when touching anything under app/Services/Gmail, the Gmail controllers or Gmail tests.
---

# Gmail integration

We talk to Google with Laravel's `Http` client directly. No Google SDK: the REST calls we need are few and this keeps them easy to fake.

## OAuth

- Scopes: `openid email https://www.googleapis.com/auth/gmail.modify`. `gmail.modify` covers read, trash and send.
- Always send `access_type=offline` and `prompt=consent`, otherwise Google does not return a refresh token on reconnect.
- A random `state` goes into the session before the redirect and is compared with `hash_equals` in the callback.
- Tokens are stored with the `encrypted` cast. If Google returns no new refresh token, keep the old one.

## Tokens

- `GmailTokenManager::validAccessToken()` refreshes when the token expires within 60 seconds.
- Refresh answering `invalid_grant` (revoked or expired) sets `needs_reconnect = true` and throws `GmailReconnectRequiredException`. The UI shows "Reconnect Gmail".
- A 401 from the API triggers one forced refresh and one retry, then the reconnect path.

## Sync

- Range comes from `SyncRange` (1, 3, 6, 12 months, all) and becomes `after:YYYY/MM/DD` in the Gmail query.
- Query also excludes trash, drafts, sent and chats. `includeSpamTrash=true` so spam can be shown.
- List ids page by page (newest first), drop ids already stored for this user, stop once we have cap + 1 new ids. `has_more` is true when we found more than the cap or there are pages left we did not scan.
- Fetch details with `Http::pool` in chunks of 10. One failing message is logged and skipped, it does not fail the sync.
- A cache lock per user stops two syncs running at once.

## Mapping

- Category from labels: `SPAM` wins, then `CATEGORY_PROMOTIONS`, `CATEGORY_SOCIAL`, `CATEGORY_UPDATES`, `CATEGORY_FORUMS`, everything else is `primary`.
- Body: walk the MIME tree, take the first `text/plain` and the first `text/html`, base64url decode, convert charset to UTF-8. Skip parts with a filename (attachments).
- Keep `Message-ID` and `References` headers: threaded replies need them.

## Trash and send

- Trash with `POST messages/{id}/trash`, one call per id in pooled chunks. A 404 means it is already gone in Gmail, treat it as deleted.
- Replies are built with Symfony Mime, `In-Reply-To` is the original `Message-ID`, `References` is the original references plus that id, subject gets a single `Re:` prefix, and the call sends `threadId`.

## Traps

- Gmail base64 is URL safe. Use `strtr($data, '-_', '+/')` before `base64_decode`.
- `internalDate` is milliseconds.
- Quota is roughly 250 units per user per second; `messages.get` costs 5. Keep pool chunks small.
