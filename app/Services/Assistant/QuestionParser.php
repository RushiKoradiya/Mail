<?php

namespace App\Services\Assistant;

use App\Enums\MailCategory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Pulls simple filters out of a question with plain rules, so the server can
 * narrow the mailbox before anything is sent to the model.
 */
class QuestionParser
{
    private const STOP_WORDS = [
        'a', 'about', 'all', 'am', 'an', 'and', 'any', 'anyone', 'anything', 'are', 'as', 'at', 'be', 'by',
        'can', 'could', 'did', 'do', 'does', 'email', 'emails', 'for', 'from', 'get', 'give', 'got', 'had',
        'has', 'have', 'how', 'i', 'in', 'inbox', 'is', 'it', 'list', 'mail', 'mails', 'many', 'me', 'message',
        'messages', 'my', 'of', 'on', 'or', 'please', 'received', 'regarding', 'send', 'sent', 'show', 'so',
        'some', 'tell', 'that', 'the', 'there', 'they', 'this', 'to', 'was', 'were', 'what', 'when', 'which',
        'who', 'whom', 'why', 'with', 'wrote', 'you', 'find', 'related', 'summarise', 'summarize',
    ];

    private const DATE_WORDS = [
        'today', 'yesterday', 'week', 'month', 'last', 'past', 'this', 'days', 'day', 'recent', 'recently', 'latest', 'new', 'newest',
    ];

    private const NOT_A_SENDER = ['who', 'what', 'anyone', 'anybody', 'someone', 'i', 'me', 'we', 'they', 'he', 'she', 'you', 'last', 'this', 'today', 'yesterday', 'the'];

    public function parse(string $question): QuestionFilters
    {
        $text = Str::lower(trim($question));

        [$receivedFrom, $receivedUntil] = $this->dateWindow($text);
        $senderTerms = $this->senderTerms($question);
        $category = $this->category($text);

        $highPriorityOnly = (bool) preg_match('/\b(urgent|important|high priority|high-priority|priority)\b/', $text);
        $unrepliedOnly = (bool) preg_match("/\b(not replied|unreplied|unanswered|haven't replied|have not replied|no reply|not answered)\b/", $text);

        $ignored = array_merge(
            self::STOP_WORDS,
            self::DATE_WORDS,
            array_map(fn ($term) => Str::lower($term), $senderTerms),
            ['urgent', 'important', 'priority', 'high', 'replied', 'unreplied', 'unanswered', 'reply', 'not', 'answered'],
            $category ? [$category->value] : [],
        );

        $keywords = collect(preg_split('/[^\p{L}\p{N}@.]+/u', $text, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $word) => trim($word, '.'))
            ->filter(fn (string $word) => mb_strlen($word) >= 3 && ! is_numeric($word) && ! in_array($word, $ignored, true))
            ->map(fn (string $word) => $this->singular($word))
            ->unique()
            ->take(6)
            ->values()
            ->all();

        return new QuestionFilters($receivedFrom, $receivedUntil, $senderTerms, $keywords, $highPriorityOnly, $unrepliedOnly, $category);
    }

    /**
     * @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable}
     */
    private function dateWindow(string $text): array
    {
        $now = CarbonImmutable::now();

        if (preg_match('/\b(?:last|past)\s+(\d{1,3})\s+days?\b/', $text, $matches)) {
            return [$now->subDays((int) $matches[1])->startOfDay(), null];
        }

        return match (true) {
            str_contains($text, 'yesterday') => [$now->subDay()->startOfDay(), $now->subDay()->endOfDay()],
            str_contains($text, 'today') => [$now->startOfDay(), null],
            str_contains($text, 'last week') => [$now->subWeek()->startOfWeek(), $now->subWeek()->endOfWeek()],
            str_contains($text, 'this week') => [$now->startOfWeek(), null],
            str_contains($text, 'last month') => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            str_contains($text, 'this month') => [$now->startOfMonth(), null],
            default => [null, null],
        };
    }

    /**
     * @return array<int, string>
     */
    private function senderTerms(string $question): array
    {
        $name = "([\p{L}][\p{L}\p{N}.'_@-]*)";

        $patterns = [
            "/\bfrom\s+{$name}/iu",
            "/\b(?:did|has|have|does)\s+{$name}\s+(?:send|sent|write|wrote|email|mail|say)/iu",
            "/\b{$name}\s+(?:sent|wrote|emailed|mailed)\b/iu",
            "/\bby\s+{$name}/iu",
        ];

        $terms = [];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $question, $matches)) {
                foreach ($matches[1] as $term) {
                    $term = trim($term, ".'");

                    if (mb_strlen($term) >= 2 && ! in_array(Str::lower($term), self::NOT_A_SENDER, true) && ! in_array(Str::lower($term), self::DATE_WORDS, true)) {
                        $terms[] = $term;
                    }
                }
            }
        }

        return array_values(array_unique($terms));
    }

    private function category(string $text): ?MailCategory
    {
        foreach ([MailCategory::Promotions, MailCategory::Social, MailCategory::Updates, MailCategory::Forums, MailCategory::Spam] as $category) {
            if (preg_match('/\b'.$category->value.'\b/', $text)) {
                return $category;
            }
        }

        return null;
    }

    private function singular(string $word): string
    {
        return match (true) {
            str_contains($word, '@') => $word,
            str_ends_with($word, 'ies') && mb_strlen($word) > 4 => mb_substr($word, 0, -3).'y',
            str_ends_with($word, 'ses') || str_ends_with($word, 'xes') => mb_substr($word, 0, -2),
            str_ends_with($word, 's') && ! str_ends_with($word, 'ss') && mb_strlen($word) > 3 => mb_substr($word, 0, -1),
            default => $word,
        };
    }
}
