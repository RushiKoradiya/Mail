<?php

namespace App\Services\Assistant;

use App\Enums\MailCategory;
use App\Enums\PriorityLevel;
use App\Models\Email;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CandidateFinder
{
    private const SEARCH_COLUMNS = ['subject', 'snippet', 'summary', 'sender_name', 'sender_email'];

    /**
     * @return array{emails: Collection<int, Email>, total: int}
     */
    public function find(User $user, QuestionFilters $filters, int $limit): array
    {
        $query = $this->filteredQuery($user, $filters);

        if ($filters->keywords !== []) {
            $fullTextQuery = (clone $query)->whereFullText(self::SEARCH_COLUMNS, $this->booleanSearch($filters->keywords), ['mode' => 'boolean']);
            $total = $fullTextQuery->count();

            // FULLTEXT skips short words and stop words, so fall back to LIKE before giving up.
            if ($total === 0) {
                $fullTextQuery = (clone $query)->where(function (Builder $nested) use ($filters) {
                    foreach ($filters->keywords as $keyword) {
                        foreach (['subject', 'snippet', 'summary'] as $column) {
                            $nested->orWhere($column, 'like', '%'.$this->escapeLike($keyword).'%');
                        }
                    }
                });
                $total = $fullTextQuery->count();
            }

            $query = $fullTextQuery;
        } else {
            $total = (clone $query)->count();
        }

        return [
            'emails' => $query->newestFirst()->limit($limit)->get(),
            'total' => $total,
        ];
    }

    private function filteredQuery(User $user, QuestionFilters $filters): HasMany
    {
        $query = $user->emails()->select(Email::LIST_COLUMNS);

        if ($filters->category !== null) {
            $query->where('category', $filters->category);
        } else {
            $query->where('category', '!=', MailCategory::Spam);
        }

        if ($filters->receivedFrom !== null) {
            $query->where('received_at', '>=', $filters->receivedFrom);
        }

        if ($filters->receivedUntil !== null) {
            $query->where('received_at', '<=', $filters->receivedUntil);
        }

        if ($filters->senderTerms !== []) {
            $query->where(function (Builder $nested) use ($filters) {
                foreach ($filters->senderTerms as $term) {
                    $like = '%'.$this->escapeLike($term).'%';
                    $nested->orWhere('sender_name', 'like', $like)->orWhere('sender_email', 'like', $like);
                }
            });
        }

        if ($filters->highPriorityOnly) {
            $query->where('priority_score', '>=', PriorityLevel::HIGH_THRESHOLD);
        }

        if ($filters->unrepliedOnly) {
            $query->whereNull('replied_at');
        }

        return $query;
    }

    /**
     * @param  array<int, string>  $keywords
     */
    private function booleanSearch(array $keywords): string
    {
        return collect($keywords)
            ->map(fn (string $keyword) => preg_replace('/[+\-><()~*"@]+/', ' ', $keyword))
            ->map(fn (string $keyword) => trim($keyword))
            ->filter()
            ->map(fn (string $keyword) => str_contains($keyword, ' ') ? '"'.$keyword.'"' : $keyword.'*')
            ->implode(' ');
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
