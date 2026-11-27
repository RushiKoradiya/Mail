# MailMind working rules (digest)

Short copy of `.agents/AGENTS.md` so the rules are always loaded. If they disagree, AGENTS.md wins.

## Before writing code
- Read the skill for the area: `laravel-architecture`, `database-schema`, `gmail-integration`, `ai-integration`, `security`, `testing`, `frontend-blade`, `git-and-commits` (all under `.agents/skills/<name>/SKILL.md`).
- Look at a neighbouring class and copy its shape before generating a new one.

## Code
- Descriptive names, no abbreviations.
- Thin controllers. Form Requests validate. Services own logic. `GmailClient` and `LlmClient` own HTTP.
- `use` imports at the top, never inline FQCNs. `config()`, never `env()`, outside config files.
- Laravel 13 model attributes (`#[Fillable]`, `#[Hidden]`) like the skeleton `User` model.
- No inline `style`, `<style>`, `<script>` or `onclick` in Blade. Assets live in `public/css` and `public/js`.
- Short "why" comments only. No em dashes anywhere. No commented out code.

## Security
- Every mail query is scoped to the current user. Other users' mail returns 404.
- HTML mail renders only inside the sandboxed iframe route with its CSP header.
- Bulk delete: at most 200 ids, filtered by owner, response lists exactly what was deleted.
- Never log mail bodies, subjects, tokens or API keys.

## External services
- All Gmail and LLM calls have timeouts and are faked in tests (`Http::preventStrayRequests()`).
- AI failure, bad JSON or a 429 never breaks a sync.
- A revoked refresh token sets the account to "needs reconnect".

## Tests
- PHPUnit classes in `tests/Feature` and `tests/Unit`. Run `php artisan test` or `vendor/bin/phpunit <path>`.
- Tests use the `mailmind_testing` MySQL database (FULLTEXT needs MySQL).
- After changes: covering tests, `php -l`, `vendor/bin/pint <changed files>`.

## Git
- Small commits, one idea each, imperative subject under 72 chars, no AI sign-off in the message body unless asked.
- Never commit `.env`, `vendor/`, or anything holding a token.
