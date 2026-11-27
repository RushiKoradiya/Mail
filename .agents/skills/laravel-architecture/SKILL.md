---
name: laravel-architecture
description: How MailMind's Laravel 13 code is layered (routes, form requests, thin controllers, services, API clients, exceptions, config). Use when adding or changing a controller, service, form request, model, middleware, exception or config value.
---

# Laravel architecture in MailMind

## Layers

| Layer | Lives in | Does | Never does |
|---|---|---|---|
| Route | `routes/web.php` | URL, middleware (`auth`, `approved`, `admin`, `throttle`), `->can()` | logic |
| Form Request | `app/Http/Requests/<Area>/` | validation rules, limits (max 200 ids) | queries beyond `exists` rules |
| Controller | `app/Http/Controllers/<Area>/` | call one service, shape the response | HTTP calls, loops over mail, raw queries |
| Service | `app/Services/<Area>/` | business rules, orchestration, transactions | read `$request` |
| Client | `app/Services/Gmail/GmailClient.php`, `app/Services/Ai/LlmClient.php` | one method per remote endpoint, timeouts, error mapping | business rules |
| Model | `app/Models/` | relations, casts, scopes, small accessors | HTTP, heavy logic |
| Enum | `app/Enums/` | fixed value sets (`MailCategory`, `PriorityLevel`, `AnalysisStatus`, `SyncRange`) | |

## Rules

- Inject dependencies through the constructor with property promotion. Resolve from the container, never `new` a service inside another service.
- Models use Laravel 13 attributes: `#[Fillable([...])]`, `#[Hidden([...])]`. Casts go in `casts()`.
- Enums are backed string enums and are used as casts on the model.
- Domain errors are exceptions in `app/Exceptions/` (`GmailReconnectRequiredException`, `GmailRequestException`, `AiRateLimitedException`, `AiRequestException`). Controllers do not catch them one by one: `bootstrap/app.php` renders them to JSON with a stable `error` code.
- JSON endpoints return `{"message": "...", ...}` on success and `{"error": "code", "message": "..."}` on failure.
- All app settings live in `config/mailmind.php` (sync cap, AI limits, admin emails) or `config/services.php` (Google, LLM credentials).
- Middleware aliases are registered in `bootstrap/app.php`.

## Traps

- `env()` returns null once config is cached. Read through `config()`.
- Do not return Eloquent models straight to JSON when they hold tokens. Use `#[Hidden]` and explicit arrays.
- A service method that does two remote things (Gmail trash then DB delete) must leave the DB matching Gmail when the second step fails halfway. Delete from the DB only what Gmail confirmed.
