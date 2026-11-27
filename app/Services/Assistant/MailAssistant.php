<?php

namespace App\Services\Assistant;

use App\Exceptions\AiNotConfiguredException;
use App\Exceptions\AiRateLimitedException;
use App\Exceptions\AiRequestException;
use App\Exceptions\InvalidAiResponseException;
use App\Models\Email;
use App\Models\User;
use App\Services\Ai\LlmClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Answers questions about the inbox. The server narrows the mailbox first and
 * only a short list of candidate rows (never bodies) is sent to the model.
 */
class MailAssistant
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
        You help a user understand their email inbox. You get their question and a numbered list of candidate mails
        the server already picked. Use only that list, never guess about mail you were not shown.
        Answer in at most three short sentences. Then list the ids of the mails that answer the question.
        Answer with JSON only: {"answer": "...", "email_ids": [12, 15]}
        If none of the mails fit, say so and return an empty email_ids list.
        PROMPT;

    private const MAX_ATTEMPTS = 2;

    private const LINE_CHARACTERS = 220;

    public function __construct(
        private readonly QuestionParser $parser,
        private readonly CandidateFinder $finder,
        private readonly LlmClient $llm,
    ) {}

    public function ask(User $user, string $question): AssistantAnswer
    {
        $filters = $this->parser->parse($question);
        ['emails' => $candidates, 'total' => $total] = $this->finder->find($user, $filters, (int) config('mailmind.assistant.candidate_limit'));

        if ($candidates->isEmpty()) {
            return new AssistantAnswer('I could not find any mail matching that. Try other words or sync a wider date range.', collect(), false);
        }

        try {
            return $this->askModel($question, $filters, $candidates, $total);
        } catch (AiNotConfiguredException|AiRateLimitedException|AiRequestException|InvalidAiResponseException $exception) {
            $reason = $exception instanceof AiRateLimitedException ? 'The AI is busy right now' : 'The AI is not available right now';

            return new AssistantAnswer(
                "{$reason}, so here are the {$candidates->count()} closest matches from a plain search ({$total} in total).",
                $candidates,
                false,
            );
        }
    }

    /**
     * @param  Collection<int, Email>  $candidates
     */
    private function askModel(string $question, QuestionFilters $filters, Collection $candidates, int $total): AssistantAnswer
    {
        $lines = $candidates->map(fn (Email $email) => Str::limit(sprintf(
            '[%d] %s | From: %s | Subject: %s | %s',
            $email->id,
            $email->received_at->toDateString(),
            $email->sender_name ? "{$email->sender_name} <{$email->sender_email}>" : $email->sender_email,
            $email->subject ?: '(no subject)',
            $email->summary ?: $email->snippet,
        ), self::LINE_CHARACTERS, '...'));

        $prompt = implode("\n", [
            'Today is '.now()->toFormattedDayDateString().'.',
            "Question: {$question}",
            "How the server picked these: {$filters->describe()}. {$total} mails matched, showing the newest {$candidates->count()}.",
            '',
            ...$lines,
        ]);

        $messages = [
            ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
            ['role' => 'user', 'content' => $prompt],
        ];

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $result = $this->llm->json($messages, maxTokens: 800);
            } catch (InvalidAiResponseException $exception) {
                if ($attempt === self::MAX_ATTEMPTS) {
                    throw $exception;
                }

                continue;
            }

            $answer = is_string($result['answer'] ?? null) ? trim($result['answer']) : '';

            if ($answer !== '') {
                return new AssistantAnswer($answer, $this->pickEmails($candidates, $result['email_ids'] ?? []), true);
            }
        }

        throw new InvalidAiResponseException;
    }

    /**
     * Only ids from the candidate list are trusted, whatever the model returns.
     *
     * @param  Collection<int, Email>  $candidates
     * @return Collection<int, Email>
     */
    private function pickEmails(Collection $candidates, mixed $emailIds): Collection
    {
        $wantedIds = collect(is_array($emailIds) ? $emailIds : [])
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique();

        return $candidates->filter(fn (Email $email) => $wantedIds->contains($email->id))->values();
    }
}
