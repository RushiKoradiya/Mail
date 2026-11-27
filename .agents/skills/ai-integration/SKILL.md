---
name: ai-integration
description: Rules for every LLM call in MailMind (summary and priority, reply drafting, assistant chat): the OpenAI compatible client, JSON contract, retry once on bad JSON, fallbacks, rate limits and token limits. Use when changing app/Services/Ai, prompts, AI config or AI tests.
---

# AI integration

`LlmClient` speaks the OpenAI compatible chat completions API. `AiProvider::fromConfig()` reads `AI_PROVIDER` (groq, gemini, openai, grok, openrouter) and `AI_API_KEY`, and fills the endpoint, default model, token limit field and extra options from `config/ai.php`. `AI_MODEL` and `AI_BASE_URL` override the preset. Default is Groq. Adding a provider means adding one preset, never an `if` in the client.

No `temperature`: OpenAI reasoning models reject it. Token limits are generous (700 summary, 800 assistant, 1200 draft) because reasoning models spend tokens before answering.

## Contract

- Every call asks for `response_format: json_object` and the prompt states the exact JSON keys.
- Summary call returns `{"summary": string, "priority_score": int}`. Score is clamped to 1..100. Level: High >= 70, Medium >= 40, else Low (`PriorityLevel::fromScore`).
- Bad JSON or wrong shape: retry once. Second failure: store the fallback (snippet as summary, score 40) with `analysis_status = fallback`.
- 429 from the provider throws `AiRateLimitedException`. The analyser stops the batch, leaves the rest `pending`, and the sync still succeeds.
- Any other request failure leaves that mail `pending` for the next sync.
- No API key configured: skip AI, nothing breaks.

## Token limits

- Per sync only the newest `MAILMIND_AI_ANALYSE_PER_SYNC` pending mails are analysed.
- Mail body sent to the model is plain text, whitespace collapsed, cut to `MAILMIND_AI_BODY_CHARS`.
- Assistant chat never sends the mailbox. The server filters first (keywords, sender, date words) and sends at most `MAILMIND_ASSISTANT_CANDIDATES` rows of id, sender, date, subject, summary. Ids the model returns are checked against that candidate list.

## Rules

- Prompts live as constants or small methods in the service that uses them, written plainly.
- Never log prompt text or model output. Log status code and email id only.
- Timeouts on every call (`AI_TIMEOUT`).
