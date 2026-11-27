# MailMind

A small AI assisted Gmail dashboard. You sign up, an admin approves you, you connect Gmail and sync. Each new mail gets a one or two line summary and a 1 to 100 priority score from an LLM. You can browse by Gmail category, sort by priority, read mail, reply (with an AI draft if you want), bulk delete to Gmail Trash, and ask an assistant questions about your inbox.

## Stack and why

| Part | Choice | Why |
|---|---|---|
| Backend | Laravel 13, PHP 8.3+ | Mature auth, validation, policies, HTTP client with pooling and faking, all built in |
| Database | MySQL 8 | Asked for in the brief. FULLTEXT index powers the assistant search |
| Gmail | Gmail REST API through Laravel's `Http` client | Only seven endpoints are needed. No Google SDK keeps the code small and every call easy to fake in tests |
| AI | Groq by default, or Gemini, OpenAI, xAI Grok, OpenRouter | One OpenAI compatible client. Switching provider is `AI_PROVIDER` and `AI_API_KEY` in `.env` |
| Frontend | Blade, one plain CSS file, small vanilla JS modules | No build step to set up. The list is server rendered, JS only handles sync, detail, reply, delete and chat. Light theme only |

## Setup

Short version below. For a step by step walkthrough from the zip, with what you need and a troubleshooting table, see [STEPS.md](STEPS.md).

Requirements: PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `iconv`; Composer; MySQL 8.

```bash
git clone <repo-url> mailmind && cd mailmind
composer install
cp .env.example .env
php artisan key:generate
```

Create the database and set `DB_*` in `.env`:

```sql
CREATE DATABASE mailmind CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then:

```bash
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000.

### Test logins

The seeder creates three accounts, all with password `password`:

| Email | What it shows |
|---|---|
| `admin@mailmind.test` | Admin. Open "Users" to approve or revoke people |
| `demo@mailmind.test` | Approved user with 22 sample mails already summarised, so the list, tabs, sorting, detail, HTML view, chips and assistant can be tried without Google. Delete, reply and sync need a real Gmail connection and will say so |
| `pending@mailmind.test` | Not approved yet, lands on the pending page |

`admin@mailmind.test` is in `ADMIN_EMAILS` in `.env.example`. Change the passwords or drop the seeder outside of a demo.

### Google OAuth

Google Cloud console is at https://console.cloud.google.com. The menu names below are the ones Google uses today, they move around now and then.

1. **Create a project.** Project picker at the top > New project > name it `MailMind` > Create, then select it.
2. **Turn on the Gmail API.** APIs & Services > Library > search "Gmail API" > Enable.
3. **Set up the consent screen** (Google Auth Platform, older consoles call it OAuth consent screen):
   * Branding: app name `MailMind`, your email as support and developer contact.
   * Audience: user type **External**. Leave it in **Testing** and add every Google account you will connect under **Test users**. Only those accounts can sign in while the app is in testing.
   * Data access: Add or remove scopes > add `https://www.googleapis.com/auth/gmail.modify` (it is listed as a restricted scope, which is fine in testing mode).
4. **Create the OAuth client.** Clients (or Credentials > Create credentials > OAuth client ID) > application type **Web application**.
   * Authorised redirect URI: `http://localhost:8000/gmail/callback`. It must match `GOOGLE_REDIRECT_URI` exactly, including the port. If you serve the app on another port or domain, change both.
   * Authorised JavaScript origins can stay empty, the flow is server side.
5. **Copy the client id and secret into `.env`:**

```
GOOGLE_CLIENT_ID=1234567890-abc.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-...
GOOGLE_REDIRECT_URI="${APP_URL}/gmail/callback"
```

6. Run `php artisan config:clear`, log in to MailMind, press **Connect Gmail**, pick a test user account and tick the Gmail permission. You will see "Google hasn't verified this app", which is expected in testing mode: Continue.

Common errors: `redirect_uri_mismatch` means the URI in step 4 differs from `.env`; `access_denied` means the account is not in Test users; "MailMind needs access to Gmail" means the Gmail box was left unticked on the consent screen.

`gmail.modify` is the one scope that covers reading, moving to Trash and sending. It does not allow permanent delete. Refresh tokens of apps in testing mode expire after 7 days, after which MailMind shows "Reconnect Gmail".

### AI provider

Pick a provider and paste its key. Those two lines are all that changes:

```
AI_PROVIDER=groq
AI_API_KEY=your-key
```

| `AI_PROVIDER` | Company | Default model | Key from | Cost |
|---|---|---|---|---|
| `groq` | Groq | `openai/gpt-oss-120b` | https://console.groq.com/keys | Free tier |
| `gemini` | Google | `gemini-flash-latest` | https://aistudio.google.com/apikey | Free tier |
| `openai` | OpenAI | `gpt-5-mini` | https://platform.openai.com/api-keys | Paid |
| `grok` | xAI | `grok-4.7` | https://console.x.ai | Paid |
| `openrouter` | OpenRouter | `openai/gpt-oss-120b` | https://openrouter.ai/keys | Some free models |

All five speak the same OpenAI style chat completions API, so one client (`app/Services/Ai/LlmClient.php`) talks to every one of them. The endpoint, default model and the small differences between providers (OpenAI wants `max_completion_tokens` instead of `max_tokens`, reasoning models get a low reasoning effort) live in `config/ai.php`. Adding another compatible provider is one more entry there.

Providers rename and retire models often (Groq shut down `llama-3.1-8b-instant` in 2026, for example). If the default stops working, set `AI_MODEL` to a current one without touching code. `AI_BASE_URL` points at a proxy or a self hosted server if you need that.

**Why Groq is the default.** Groq (with a q) is an inference company, not the Grok model from xAI. It runs open models on its own chips, so answers come back in well under a second, which matters because sync summarises up to 15 mails inside one request. It has a free tier that needs no card, its JSON mode is reliable, and it uses the OpenAI request format, so nothing in the code is Groq specific. Grok from xAI is supported too, as `AI_PROVIDER=grok`.

Without a key the app still works: sync stores mail, rows show the Gmail snippet, the assistant falls back to plain search results.

### Running the tests

The tests run against a separate MySQL database (FULLTEXT and enum columns need real MySQL):

```sql
CREATE DATABASE mailmind_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan test
```

Gmail and the LLM are replaced by in-memory fakes (`tests/Support/FakeGmail.php`, `tests/Support/FakeLlm.php`) and `Http::preventStrayRequests()` fails any test that tries a real request. 95 tests cover auth and approval, OAuth, sync, AI analysis, the mailbox, delete, replies and the assistant.

## What is done

| Feature | Status | Notes |
|---|---|---|
| A. Login and admin approval | Done | Pending page, `ADMIN_EMAILS` is the source of truth for admins (adding promotes, removing demotes), approve and revoke, admins cannot revoke themselves or an env admin, login rate limited |
| B. Gmail connect and sync | Done | OAuth with state check, encrypted tokens, refresh before expiry and on 401, 1/3/6/12 months or all, 200 per click with "more remain" message, reconnect banner |
| C. AI summary and priority | Done | JSON mode, one retry, fallback default, rate limit or outage never breaks sync, newest pending mails only |
| D. Mail list and detail | Done | All eight tabs with counts, newest first, priority toggle, body loaded on open, sandboxed HTML, plain text toggle |
| E. Delete | Done | Checkboxes, select all, up to 200, Gmail Trash first, response lists `deleted`, `failed`, `not_found` |
| F. Security | Done | Ownership on every mail route and query, `.env.example` with every variable |
| AI reply | Done | Generate or improve a draft, send in the same thread, stored in `replies`, mail marked replied |
| AI agent chat | Done | Server side filtering, clickable results, fallback when AI is down |
| Suggestion chips | Done | Six chips from your data, answered by SQL with no AI call |
| Disconnect Gmail | Skipped | Revoke from your Google account permissions page instead |
| Background queue for sync | Skipped | Sync runs inside the request. See known issues |

## Key decisions

### Duplicate prevention

`emails` has a unique index on `(user_id, gmail_message_id)`. That index is the real guard. On top of it, sync first asks the database which ids from each Gmail listing page are already stored and only fetches the rest, so a repeated sync costs one cheap listing call and no message downloads. Inserts use `createOrFirst()`, so two overlapping syncs cannot throw on the unique key, and a per user cache lock stops two syncs from running at once anyway.

### The 200 cap and "more remain"

Gmail lists ids newest first. Sync walks the pages, keeps ids we do not have yet, and stops as soon as it has 201 new ones (or runs out of pages, or reaches 20 pages). It stores 200 and reports `has_more` when the 201st exists or pages are left. The next click picks up where the last one stopped because the stored ids are skipped. On a big mailbox the newest 20 pages can all be stored already, so in that case a second pass lists again with `before:` set to the day after the oldest stored mail, which keeps each click moving further back.

If you reconnect with a different Google account, the mail from the old account is removed in the same transaction, because it can no longer be trashed or replied to.

### Token limits

* **Summaries:** only the newest `MAILMIND_AI_ANALYSE_PER_SYNC` (default 15) pending mails are analysed per sync. The body sent to the model is plain text with whitespace collapsed and cut to `MAILMIND_AI_BODY_CHARS` (default 1500 characters). `max_tokens` on the answer is 200.
* **Time:** the summary pass stops starting new calls after 90 seconds, so a slow provider cannot hold a sync open.
* **Rate limits:** a 429 stops the batch straight away and leaves the rest as `pending`. They get picked up by the next sync. A provider outage does the same. Bad JSON is retried once, then the mail gets the Gmail snippet as its summary and a score of 40, marked as `fallback`.
* **Assistant chat:** the whole mailbox is never sent. `QuestionParser` pulls simple filters out of the question with plain rules: a sender ("from Rahul", "what did Rahul send"), a date window (today, yesterday, this or last week, this or last month, last N days), "urgent", "not replied", a category name, and the remaining keywords. `CandidateFinder` runs that as one SQL query scoped to the user (FULLTEXT on subject, snippet, summary and sender, with a `LIKE` fallback for short words). Only the newest 15 matches go to the model, one line each (id, date, sender, subject, summary), cut to 220 characters. Bodies never leave the server. The model answers with JSON and its `email_ids` are checked against the candidate list, so it cannot point at mail it was not shown. If nothing matches, no AI call is made at all.
* **Chips:** plain SQL, zero tokens.

### HTML safety

Mail HTML is never put into our own page. The detail pane loads it from `GET /emails/{id}/html` into an `<iframe sandbox="allow-popups allow-popups-to-escape-sandbox">`. With no `allow-scripts` and no `allow-same-origin`, scripts cannot run and the frame gets an opaque origin, so it cannot read our cookies or DOM. That route also sends its own `Content-Security-Policy` with the `sandbox` directive and `default-src 'none'`, so the HTML is still inert if someone opens the URL directly in a tab. Remote images, stylesheets and fonts are blocked by default (they are common tracking pixels) and a "Show remote images" button reloads the frame with them allowed. Links open in a new tab. Plain text bodies and everything else from a mail are written with `textContent` or Blade's escaping.

I chose sandboxing over server side sanitising because newsletters rely on inline styles and tables that sanitisers tend to strip, and the sandbox gives a stronger guarantee than a filter list.

### Ownership

Single mail routes use `->can('view', 'email')` or `can:reply,email`. `EmailPolicy` returns 404 rather than 403 for someone else's mail, so ids cannot be probed. Bulk delete takes ids from the browser, filters them with `where('user_id', ...)` first, and reports ids that are not yours as `not_found` without touching them. The assistant and chips query through `$user->emails()`. Tests cover each of these with a second user.

### Error handling

Expected failures are exceptions under `app/Exceptions` that extend `MailMindException`. Each has a stable code (`gmail_reconnect_required`, `gmail_not_connected`, `sync_in_progress`, `ai_rate_limited`, ...) and an HTTP status, and renders itself as JSON for fetch calls or as a flash message for normal pages. The browser switches on the code, for example to show the reconnect banner. Every Gmail and LLM call has a timeout. Logs carry ids and status codes only, never mail content or tokens.

### Delete order

Delete calls Gmail Trash first and only removes the rows Gmail confirmed. A message that is already gone in Gmail (404) counts as deleted. If Gmail fails for some ids they stay in the database and are listed as `failed`, so the app never shows mail as deleted while it is still in the inbox. If Google access is lost halfway through a large delete, the ids already trashed are still removed and reported, and the rest come back as `failed`.

### Replies

The recipient is the first valid address in `Reply-To`, or else in `From`. Address lists, `addr (Name)` comments and quoted names with commas are parsed, and a mail with no usable address gets a clear "cannot reply" error instead of a crash. If Gmail accepts the reply but saving it locally fails, the user is told it was sent, so they do not send it twice.

## Database

| Table | Purpose |
|---|---|
| `users` | adds `is_admin`, `approved_at`, `approved_by` |
| `gmail_accounts` | one per user, encrypted `access_token` and `refresh_token`, `token_expires_at`, `needs_reconnect`, `last_synced_at` |
| `emails` | light columns used by the list: ids, thread id, `Message-ID` and `References` headers, sender, subject, snippet, category, labels, `received_at`, summary, `priority_score`, `analysis_status`, `replied_at` |
| `email_bodies` | `body_text` and `body_html`, one row per mail, cascade delete. Kept apart so list queries never read large bodies |
| `replies` | each reply sent from MailMind, with the Gmail id of the sent message |
| `sync_runs` | one row per sync click with counts, `has_more` and an error code, handy for debugging |

Indexes on `emails` all start with `user_id`: `(user_id, received_at)`, `(user_id, category, received_at)`, `(user_id, priority_score)`, `(user_id, analysis_status, received_at)`, `(user_id, sender_email)`, `(user_id, replied_at)`, plus the unique key and the FULLTEXT index.

## Code layout

```
app/Services/Gmail      OAuth, token refresh, REST client, MIME parser
app/Services/Mail       sync, mailbox queries, delete, reply sending, HTML responder
app/Services/Ai         LLM client, summary and priority, reply drafts
app/Services/Assistant  question parsing, candidate search, chips
app/Http                thin controllers, form requests, JSON resources
app/Policies            EmailPolicy
public/js               http.js, mailbox.js, mail-detail.js, mail-selection.js, mail-reply.js, assistant.js
```

## Known issues

* Sync runs inside the web request. 200 mails plus 15 summaries usually takes 10 to 25 seconds. In production I would move it to a queued job and poll for progress.
* There is no email verification on sign up, so whoever registers an address listed in `ADMIN_EMAILS` first becomes admin. Create those accounts with the seeder (or register them yourself) right after deploying.
* The Replied tab shows mail you replied to from MailMind. Replies sent from Gmail itself are not detected.
* Mail without any Gmail category label (for example in accounts with category tabs turned off) is shown as Primary.
* Gmail's `after:` filter works on whole days in the account's time zone, so the edge of a range can be off by a few hours.
* The assistant's rule based parser understands common English phrasings only. Unusual questions fall back to keyword search over the newest mail.
