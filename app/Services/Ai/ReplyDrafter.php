<?php

namespace App\Services\Ai;

use App\Exceptions\InvalidAiResponseException;
use App\Models\Email;
use App\Models\User;

class ReplyDrafter
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
        You write email replies on behalf of the user. Keep the reply short, polite and specific to the mail.
        Match the language of the original mail. Do not invent facts, dates or promises the user did not give.
        Sign off with the user's first name. Answer with JSON only: {"reply": "the full reply text"}
        PROMPT;

    private const MAX_ATTEMPTS = 2;

    private const ORIGINAL_BODY_CHARACTERS = 2000;

    public function __construct(
        private readonly LlmClient $llm,
        private readonly MailTextPreparer $textPreparer,
    ) {}

    public function draft(User $user, Email $email, ?string $userDraft = null): string
    {
        $instruction = filled($userDraft)
            ? "Improve this draft from {$user->name}. Keep its meaning and anything specific it says:\n\n{$userDraft}"
            : "Write a reply from {$user->name}.";

        $messages = [
            ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
            ['role' => 'user', 'content' => implode("\n\n", [
                'Original mail:',
                $this->textPreparer->headerBlock($email),
                $this->textPreparer->bodyFor($email, self::ORIGINAL_BODY_CHARACTERS),
                $instruction,
            ])],
        ];

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $reply = $this->llm->json($messages, maxTokens: 1200)['reply'] ?? null;

                if (is_string($reply) && trim($reply) !== '') {
                    return trim($reply);
                }
            } catch (InvalidAiResponseException) {
                continue;
            }
        }

        throw new InvalidAiResponseException('The AI could not write a reply this time. Try again or write it yourself.');
    }
}
