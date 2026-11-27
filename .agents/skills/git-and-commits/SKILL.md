---
name: git-and-commits
description: How MailMind commits are shaped and how the README is kept current. Use when committing, writing a commit message, or finishing a feature.
---

# Git and commits

## Commits

- One idea per commit: a migration with its model, a service with its tests, a view with its JS. The history should read like the order the app was built in.
- Subject in the imperative, under 72 characters, no trailing full stop: `Add Gmail OAuth connect and token refresh`.
- Body only when the why is not obvious, wrapped at 72.
- Stage files by name. Never `git add -A` without checking `git status` first.
- Never commit `.env`, `vendor/`, `node_modules/`, or anything with a token.
- Do not push, rebase or force anything unless asked.

## README

- After a feature: update the done / partial / skipped table.
- New env variable: `.env.example` and the setup section in the same commit.
- Decisions worth explaining (token limits, dedupe, HTML safety) go under "Key decisions" in a few plain sentences.
