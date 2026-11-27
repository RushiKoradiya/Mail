<?php

namespace App\Services\Mail;

use App\Enums\MailboxTab;
use App\Enums\MailCategory;
use App\Models\Email;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MailboxQuery
{
    private const PER_PAGE = 50;

    public function page(User $user, MailboxTab $tab, bool $highestPriorityFirst): LengthAwarePaginator
    {
        $query = $user->emails()->select(Email::LIST_COLUMNS);

        match (true) {
            $tab === MailboxTab::Replied => $query->whereNotNull('replied_at'),
            $tab === MailboxTab::All => $query->where('category', '!=', MailCategory::Spam),
            default => $query->where('category', $tab->category()),
        };

        $highestPriorityFirst ? $query->highestPriorityFirst() : $query->newestFirst();

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * @return array<string, int> tab value => mail count
     */
    public function tabCounts(User $user): array
    {
        $perCategory = $user->emails()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($total) => (int) $total);

        $counts = [MailboxTab::All->value => $perCategory->except(MailCategory::Spam->value)->sum()];

        foreach (MailCategory::cases() as $category) {
            $counts[$category->value] = $perCategory->get($category->value, 0);
        }

        $counts[MailboxTab::Replied->value] = $user->emails()->whereNotNull('replied_at')->count();

        return $counts;
    }
}
