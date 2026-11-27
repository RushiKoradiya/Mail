---
name: security
description: MailMind's security rules: per user mail ownership, admin approval gate, HTML mail sandboxing, secrets handling, rate limits and validation caps. Use when adding a route, rendering mail content, handling ids from the browser, or touching auth and admin code.
---

# Security

## Ownership

- Single mail routes use `->can('view', 'email')`. `EmailPolicy` returns `Response::denyAsNotFound()` for other users' mail.
- Bulk routes (`delete`) accept `ids` as an array of integers, max 200, then filter with `where('user_id', $user->id)`. Ids that are not the user's are reported as not found, never touched.
- Assistant results only include ids that came from the user's own candidate query.

## Access gates

- `auth` then `approved` on every app route. Pending users see `/pending` only.
- `admin` on `/admin/*`. Admins come from `ADMIN_EMAILS` and are approved on sign up and on login. An admin cannot revoke themselves or an env admin.
- Login is rate limited per email and IP. Session is regenerated on login and invalidated on logout.

## HTML mail

- Never echo mail HTML into our page. It is served by `GET /emails/{email}/html` and shown in `<iframe sandbox="allow-popups allow-popups-to-escape-sandbox">`. No `allow-scripts`, no `allow-same-origin`, so the frame has an opaque origin and cannot run JS or read our cookies.
- That route also sends `Content-Security-Policy: sandbox allow-popups; default-src 'none'; img-src https: data: cid:; style-src 'unsafe-inline' https:; font-src https: data:` and `X-Frame-Options: SAMEORIGIN`, so opening the URL directly is still safe.
- Plain text bodies are escaped with `{{ }}` or `textContent`, never `innerHTML`.

## Secrets

- `.env` never committed or printed. `.env.example` lists every variable with placeholders.
- Tokens use the `encrypted` cast and are `#[Hidden]` on the model.

## Limits

- `throttle` on sync, AI reply, assistant and delete routes.
- Form Requests cap lengths: question 500 chars, reply body 10000 chars.
