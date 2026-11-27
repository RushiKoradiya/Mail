---
name: database-schema
description: MailMind's MySQL schema, index rules and migration rules (users, gmail_accounts, emails, email_bodies, replies, sync_runs). Use when writing a migration, adding a column or index, changing a relation, or writing a query on mail.
---

# Database schema

MySQL 8 (MAMP locally on port 8889). Schema changes only through migrations.

## Tables

| Table | Holds | Key points |
|---|---|---|
| `users` | accounts | `is_admin`, `approved_at`, `approved_by` (self FK, null on delete) |
| `gmail_accounts` | one Google connection per user | `user_id` unique, `access_token` and `refresh_token` encrypted casts, `token_expires_at`, `needs_reconnect` |
| `emails` | one row per Gmail message per user | unique `(user_id, gmail_message_id)`, light columns only, FULLTEXT on subject, snippet, summary, sender |
| `email_bodies` | text and HTML body | PK is `email_id`, cascade delete. Kept apart so list queries never load bodies |
| `replies` | replies sent from MailMind | `email_id` cascade, `gmail_message_id` of the sent reply |
| `sync_runs` | one row per sync click | counts, `has_more`, `error_code`, timings |

## Rules

- Every foreign key column is indexed. Every column in a `WHERE` or `ORDER BY` for the mail list has a composite index that starts with `user_id`.
- Duplicate prevention is enforced by the unique index, not only by application checks. Inserts use `createOrFirst()` so a race between two syncs cannot throw.
- Bodies are `longText`. Subjects and senders are trimmed to the column length before insert.
- `timestamps()` only where rows change. `email_bodies` has none.
- Write a `down()` that works.
- Never select `email_bodies` in a list query. Load the body only on the detail endpoint.
- Every query on mail starts from `$user->emails()` or has `where('user_id', ...)`.

## Traps

- InnoDB FULLTEXT ignores words shorter than 3 characters and stop words. The assistant search also falls back to `LIKE` on sender for short names.
- `utf8mb4` rejects invalid byte sequences. Clean decoded MIME parts with `mb_convert_encoding($value, 'UTF-8', 'UTF-8')` first.
- Gmail ids are hex strings up to 16 chars today. Store them as `string(64)` to be safe.
