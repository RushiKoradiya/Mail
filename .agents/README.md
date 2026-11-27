# .agents

Working notes for coding agents on MailMind.

- `AGENTS.md`: the full rules. Read once per task.
- `rules/working-rules.md`: short digest, loaded every session through the root `CLAUDE.md`.
- `skills/<area>/SKILL.md`: one page per area with the rules and traps for it. `.claude/skills` is a symlink to this folder so Claude Code picks them up as skills.

| Skill | Covers |
|---|---|
| laravel-architecture | layering, form requests, services, exceptions, config |
| database-schema | tables, indexes, migrations, query scoping |
| gmail-integration | OAuth, token refresh, sync, MIME parsing, trash, threaded replies |
| ai-integration | LLM client, JSON contract, retries, fallbacks, token limits, assistant prefilter |
| security | ownership, HTML sandbox, secrets, limits |
| testing | PHPUnit, fakes, the MySQL test database |
| frontend-blade | Blade layout, CSS and JS placement, fetch calls |
| git-and-commits | commit shape, README upkeep |
