<?php

namespace App\Services\Assistant;

use App\Enums\MailCategory;
use App\Enums\PriorityLevel;
use App\Models\Email;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Quick questions answered straight from the database. No AI call, no tokens.
 */
class SuggestionChips
{
    public const MAX_CHIPS = 6;

    private const LIST_SIZE = 10;

    private const BILL_WORDS = ['invoice', 'bill', 'payment', 'receipt', 'due', 'statement', 'paid'];

    /**
     * @return array<int, array{key: string, label: string}>
     */
    public function available(User $user): array
    {
        if (! $user->emails()->exists()) {
            return [];
        }

        $chips = [];
        $topSender = $this->topSender($user);

        if ($topSender !== null) {
            $chips[] = ['key' => 'top-sender', 'label' => 'Last 5 from '.Str::limit($topSender['label'], 24, '...')];
        }

        if ($this->billQuery($user)->exists()) {
            $chips[] = ['key' => 'bills', 'label' => 'Mails with bills'];
        }

        $chips[] = ['key' => 'total', 'label' => 'Total mail count'];

        if ($this->highPriorityQuery($user)->exists()) {
            $chips[] = ['key' => 'high-priority', 'label' => 'High priority mails'];
        }

        if ($this->notRepliedQuery($user)->exists()) {
            $chips[] = ['key' => 'not-replied', 'label' => 'Not replied'];
        }

        if ($this->lastSevenDaysQuery($user)->exists()) {
            $chips[] = ['key' => 'last-7-days', 'label' => 'Last 7 days'];
        }

        return array_slice($chips, 0, self::MAX_CHIPS);
    }

    public function answer(User $user, string $chipKey): ?AssistantAnswer
    {
        return match ($chipKey) {
            'top-sender' => $this->topSenderAnswer($user),
            'bills' => $this->listAnswer($this->billQuery($user), 'mails look like bills, invoices or payments'),
            'total' => $this->totalAnswer($user),
            'high-priority' => $this->listAnswer($this->highPriorityQuery($user), 'mails are marked high priority'),
            'not-replied' => $this->listAnswer($this->notRepliedQuery($user), 'primary mails have no reply from you yet'),
            'last-7-days' => $this->listAnswer($this->lastSevenDaysQuery($user), 'mails arrived in the last 7 days'),
            default => null,
        };
    }

    /**
     * @return array{email: string, label: string, total: int}|null
     */
    private function topSender(User $user): ?array
    {
        $row = $user->emails()
            ->where('category', '!=', MailCategory::Spam)
            ->selectRaw('sender_email, max(sender_name) as sender_name, count(*) as total')
            ->groupBy('sender_email')
            ->orderByDesc('total')
            ->first();

        if ($row === null) {
            return null;
        }

        return [
            'email' => $row->sender_email,
            'label' => $row->sender_name ?: $row->sender_email,
            'total' => (int) $row->total,
        ];
    }

    private function topSenderAnswer(User $user): ?AssistantAnswer
    {
        $topSender = $this->topSender($user);

        if ($topSender === null) {
            return null;
        }

        $emails = $user->emails()->select(Email::LIST_COLUMNS)
            ->where('sender_email', $topSender['email'])
            ->newestFirst()
            ->limit(5)
            ->get();

        $shown = $emails->count() === 1 ? 'Here is the latest one.' : "Here are the latest {$emails->count()}.";

        return new AssistantAnswer(
            "{$topSender['label']} sends you the most mail ({$topSender['total']} in total). {$shown}",
            $emails,
            false,
        );
    }

    private function totalAnswer(User $user): AssistantAnswer
    {
        $perCategory = $user->emails()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        if ($perCategory->isEmpty()) {
            return new AssistantAnswer('You have no mail synced yet.', collect(), false);
        }

        $breakdown = collect(MailCategory::cases())
            ->filter(fn (MailCategory $category) => $perCategory->has($category->value))
            ->map(fn (MailCategory $category) => $perCategory[$category->value].' '.Str::lower($category->label()))
            ->implode(', ');

        return new AssistantAnswer("You have {$perCategory->sum()} mails synced: {$breakdown}.", collect(), false);
    }

    private function listAnswer(HasMany $query, string $description): AssistantAnswer
    {
        $total = (clone $query)->count();
        $emails = $query->select(Email::LIST_COLUMNS)->newestFirst()->limit(self::LIST_SIZE)->get();

        $answer = "{$total} {$description}.";

        if ($total > self::LIST_SIZE) {
            $answer .= ' Showing the newest '.self::LIST_SIZE.'.';
        }

        return new AssistantAnswer($answer, $emails, false);
    }

    private function billQuery(User $user): HasMany
    {
        return $user->emails()
            ->where('category', '!=', MailCategory::Spam)
            ->where(function ($query) {
                foreach (self::BILL_WORDS as $word) {
                    $query->orWhere('subject', 'like', "%{$word}%")->orWhere('summary', 'like', "%{$word}%");
                }
            });
    }

    private function highPriorityQuery(User $user): HasMany
    {
        return $user->emails()->where('priority_score', '>=', PriorityLevel::HIGH_THRESHOLD);
    }

    private function notRepliedQuery(User $user): HasMany
    {
        return $user->emails()->where('category', MailCategory::Primary)->whereNull('replied_at');
    }

    private function lastSevenDaysQuery(User $user): HasMany
    {
        return $user->emails()
            ->where('category', '!=', MailCategory::Spam)
            ->where('received_at', '>=', now()->subDays(7)->startOfDay());
    }
}
