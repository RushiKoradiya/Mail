# MailMind: rules for every agent

These rules apply to every agent working in this repository (Claude, Codex, Gemini, Cursor or any other). Code that breaks one of them is not finished: name the rule, say why it is broken, and fix it.

MailMind is a Laravel 13 + MySQL app. A user signs up, waits for admin approval, connects Gmail, syncs mail, gets an AI summary and priority per mail, browses by category, replies, bulk deletes and chats with an assistant about the inbox. The brief is `MailMind_Practical_Assignment.pdf` in the repo root. The graders care most about clean code, database design, API integration, security and error handling, so those win over feature count.

## How to use this folder

Read this page once per task, then the skill for the area you are about to touch, before writing code.

| You are working on | Read first |
|---|---|
| Controllers, services, form requests, models, config, exceptions | `.agents/skills/laravel-architecture/SKILL.md` |
| A migration, table, column, index, model relation, a query | `.agents/skills/database-schema/SKILL.md` |
| Google OAuth, tokens, sync, MIME parsing, trash, sending a reply | `.agents/skills/gmail-integration/SKILL.md` |
| Any LLM call: summary, priority, reply drafting, the assistant chat | `.agents/skills/ai-integration/SKILL.md` |
| Ownership checks, HTML mail rendering, secrets, validation limits | `.agents/skills/security/SKILL.md` |
| Writing or running tests | `.agents/skills/testing/SKILL.md` |
| Blade views, CSS, the browser JS | `.agents/skills/frontend-blade/SKILL.md` |
| Commits, branches, the README | `.agents/skills/git-and-commits/SKILL.md` |

The short always-loaded digest is `.agents/rules/working-rules.md`. If it disagrees with this page, this page wins.

---

## Rule 1: Names say what things are

- No abbreviations in variables, methods, columns or routes. `$gmailMessageId`, not `$gmid`. `received_at`, not `rcv_dt`.
- Methods are verbs that state intent: `fetchNewMessageIds()`, `markAsReplied()`.
- Booleans read as questions: `$hasMoreToSync`, `needsReconnect()`.

## Rule 2: Thin controllers

- A controller validates (through a Form Request), calls one service or action, and returns a response. No queries beyond loading the scoped model, no business rules, no HTTP calls.
- Business logic lives in `app/Services/<Area>/`. External APIs live behind a client class (`GmailClient`, `LlmClient`) so they can be faked in tests.
- Every class is imported with `use` at the top. No inline fully qualified names.
- `config()` outside config files, never `env()`.
- Explicit parameter and return types, constructor property promotion, curly braces always.

## Rule 3: Ownership is checked on every mail route

A user must never see, reply to or delete another user's mail. Every query on `emails`, `email_bodies`, `replies` or `sync_runs` is scoped to the signed in user, either through the `$user->emails()` relation or through the `EmailPolicy`. A mail that belongs to someone else returns 404, not 403. Bulk endpoints filter ids by `user_id` before doing anything, and report back exactly which ids were acted on.

## Rule 4: External calls fail softly

Gmail and the LLM are networks we do not control. Every call has a timeout. A failed AI call never breaks a sync: it falls back or leaves the mail pending. A revoked Google token turns into a "Reconnect Gmail" state, not a 500. Errors are logged with ids and status codes only, never with mail content, tokens or keys.

## Rule 5: Code reads as if a careful person wrote it

- Comments only where the code cannot say it: a one or two line "why" above a tricky branch. No essays, no "Note:", no "Important:", no emoji, no commented out code, no dates.
- No em dashes (U+2014) anywhere: code, comments, docs, commit messages. Use a comma, a colon or a full stop.
- Match the surrounding file's style. Run `vendor/bin/pint` on files you changed.
- Do not add docblocks that only repeat the signature. Keep them for array shapes and generics.

## Rule 6: Secrets stay out of git

`.env` is never committed and never printed. Every new setting gets a line in `.env.example` with a safe placeholder and a line in `config/mailmind.php` or `config/services.php`. Tokens in the database use the `encrypted` cast.

## Rule 7: Every change is tested

Each feature or fix gets PHPUnit feature tests: the happy path, a validation failure, an ownership failure and one edge case. External HTTP is always faked and stray requests are blocked. See the testing skill.

## Rule 8: Keep the README honest

When a feature is finished, partial or skipped, the README says so. Key decisions (token limits, duplicate prevention, HTML safety) are explained there in plain words.
