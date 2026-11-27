---
name: testing
description: How to write and run MailMind tests: PHPUnit classes, the mailmind_testing MySQL database, faking Gmail and the LLM with Http::fake, and what every change must cover. Use when writing or running a test or reading a test result.
---

# Testing

## Rules

- PHPUnit classes extending `Tests\TestCase`, in `tests/Feature/<Area>` or `tests/Unit`.
- Feature tests use `RefreshDatabase` against MySQL database `mailmind_testing` (set in `phpunit.xml`). FULLTEXT and enum columns need real MySQL.
- `Tests\TestCase` calls `Http::preventStrayRequests()`. Every Gmail or LLM call in a test must be faked with `Http::fake()` keyed by URL pattern.
- Every change covers: happy path, validation failure, another user's mail (expect 404), and one edge case.
- Build Gmail payloads with `Tests\Support\GmailFixtures` instead of pasting JSON in each test.
- A test that fakes time uses `$this->travelTo()`.

## Running

```
php artisan test
vendor/bin/phpunit tests/Feature/Mail/DeleteEmailsTest.php
vendor/bin/phpunit --filter test_sync_skips_existing_messages
```

Create the test database once:

```
mysql -uroot -proot -h127.0.0.1 -P8889 -e "CREATE DATABASE IF NOT EXISTS mailmind_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

## Traps

- `Http::fake()` calls merge. To replace fakes inside one test, build the sequence once with `Http::sequence()`.
- `Http::pool` requests are faked by the same `Http::fake()` patterns.
- A skipped test is not a pass.
