---
name: frontend-blade
description: Rules for MailMind's Blade views, CSS and vanilla JS: layout files, asset placement, how the browser calls the JSON endpoints, and how mail content is rendered safely. Use when editing anything in resources/views, public/css or public/js.
---

# Frontend

No build step. Blade renders pages, plain CSS in `public/css/app.css`, plain ES modules in `public/js/`.

## Rules

- No inline `style`, no `<style>`, no `<script>` blocks, no `onclick` in Blade. Link files with `@push('scripts')` and `asset()`.
- Data the JS needs goes in `data-*` attributes or a `<meta>` tag (CSRF token, endpoint URLs from `route()`).
- Every fetch sends `X-CSRF-TOKEN`, `Accept: application/json`, and handles the `error` field. `gmail_reconnect_required` shows the reconnect banner.
- Mail text is inserted with `textContent`. HTML mail only through the sandboxed iframe.
- The list is server rendered with query string filters (`?tab=promotions&sort=priority`), so it works with the back button and needs no client state.
- Keep JS split by page area: `mailbox.js`, `mail-detail.js`, `assistant.js`, `http.js` (shared fetch helper).

## Look

Light theme only, no dark mode. The idea is a sorting desk: one white sheet of mail on a pale desk.

- Palette (variables at the top of `app.css`): desk `#eef1ed`, sheet `#ffffff`, ink `#1d232b`, franking green `#0e6b57` for actions, postbox red `#b3261e` high, ochre `#8a5a00` medium, slate `#59616d` low.
- Type: system sans for the interface, a system serif (Iowan Old Style, Charter, Georgia) only where you read a letter: wordmark, page headings, the open mail's subject and plain text body.
- The one loud element is the score column at the start of each row (number plus level word). Keep everything else quiet.
- Structure with rules and a 3px left border, not stacked cards with shadows. Radius 6px for controls, 4px for chips and badges.
- Avoid: pill badges everywhere, all caps labels, middle dot separators, gradient washes, dark mode toggles.
