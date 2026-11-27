<?php

namespace App\Services\Ai;

use App\Enums\AnalysisStatus;
use App\Exceptions\AiRateLimitedException;
use App\Exceptions\AiRequestException;
use App\Exceptions\InvalidAiResponseException;
use App\Models\Email;
use App\Models\User;
use Illuminate\Support\Str;

class EmailAnalyser
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
        You triage email for a busy professional. Read the mail and answer with JSON only, in this exact shape:
        {"summary": "...", "priority_score": 55}

        summary: one or two short sentences saying what the mail is about and what, if anything, the reader must do.
        priority_score: an integer from 1 to 100.
          70-100: a real person needs a reply or action soon, deadlines, payments due, security or account alerts.
          40-69: useful to read but not urgent, receipts, shipping updates, meeting notes.
          1-39: newsletters, promotions, social notifications, automated noise.
        PROMPT;

    private const MAX_ATTEMPTS = 2;

    public function __construct(
        private readonly LlmClient $llm,
        private readonly MailTextPreparer $textPreparer,
    ) {}

    /**
     * Analyses the newest pending mails for a user. Stops early when the provider
     * rate limits or is down, leaving the rest pending for the next sync.
     */
    public function analyseNewestPending(User $user): AnalysisBatchResult
    {
        if (! $this->llm->isConfigured()) {
            return new AnalysisBatchResult(0, false);
        }

        $emails = $user->emails()
            ->where('analysis_status', AnalysisStatus::Pending)
            ->newestFirst()
            ->with('body')
            ->limit((int) config('mailmind.ai.analyse_per_sync'))
            ->get();

        $analysedCount = 0;
        $stopAt = microtime(true) + (int) config('mailmind.ai.time_budget_seconds');

        foreach ($emails as $email) {
            if (microtime(true) >= $stopAt) {
                break;
            }

            try {
                $this->analyse($email);
                $analysedCount++;
            } catch (AiRateLimitedException) {
                return new AnalysisBatchResult($analysedCount, true);
            } catch (AiRequestException) {
                break;
            }
        }

        return new AnalysisBatchResult($analysedCount, false);
    }

    public function analyse(Email $email): void
    {
        $messages = [
            ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
            ['role' => 'user', 'content' => $this->textPreparer->headerBlock($email)."\n\n".$this->textPreparer->bodyFor($email)],
        ];

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $analysis = $this->validated($this->llm->json($messages, maxTokens: 700));

                $email->update([
                    'summary' => $analysis['summary'],
                    'priority_score' => $analysis['priority_score'],
                    'analysis_status' => AnalysisStatus::Analysed,
                    'analysed_at' => now(),
                ]);

                return;
            } catch (InvalidAiResponseException) {
                continue;
            }
        }

        $email->update([
            'summary' => Str::limit((string) ($email->snippet ?: $email->subject), 300, '...'),
            'priority_score' => (int) config('mailmind.ai.fallback_priority_score'),
            'analysis_status' => AnalysisStatus::Fallback,
            'analysed_at' => now(),
        ]);
    }

    /**
     * @return array{summary: string, priority_score: int}
     */
    private function validated(array $answer): array
    {
        $summary = is_string($answer['summary'] ?? null) ? trim($answer['summary']) : '';
        $score = $answer['priority_score'] ?? null;

        if ($summary === '' || ! is_numeric($score)) {
            throw new InvalidAiResponseException;
        }

        return [
            'summary' => Str::limit($summary, 480, '...'),
            'priority_score' => max(1, min(100, (int) round((float) $score))),
        ];
    }
}
