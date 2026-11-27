<?php

namespace App\Models;

use App\Enums\AnalysisStatus;
use App\Enums\MailCategory;
use App\Enums\PriorityLevel;
use Database\Factories\EmailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'gmail_message_id', 'gmail_thread_id', 'message_id_header', 'references_header',
    'sender_name', 'sender_email', 'reply_to_email', 'to_recipients', 'subject', 'snippet',
    'category', 'label_ids', 'received_at', 'summary', 'priority_score', 'analysis_status',
    'analysed_at', 'replied_at',
])]
class Email extends Model
{
    /** @use HasFactory<EmailFactory> */
    use HasFactory;

    /** Columns the list needs. Bodies are left out on purpose. */
    public const LIST_COLUMNS = [
        'id', 'user_id', 'gmail_message_id', 'sender_name', 'sender_email', 'subject', 'snippet',
        'category', 'received_at', 'summary', 'priority_score', 'analysis_status', 'replied_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => MailCategory::class,
            'analysis_status' => AnalysisStatus::class,
            'label_ids' => 'array',
            'received_at' => 'datetime',
            'analysed_at' => 'datetime',
            'replied_at' => 'datetime',
            'priority_score' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function body(): HasOne
    {
        return $this->hasOne(EmailBody::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }

    public function replyRecipient(): string
    {
        return $this->reply_to_email ?: $this->sender_email;
    }

    public function priorityLevel(): ?PriorityLevel
    {
        return $this->priority_score === null ? null : PriorityLevel::fromScore($this->priority_score);
    }

    public function isHighPriority(): bool
    {
        return $this->priorityLevel() === PriorityLevel::High;
    }

    public function senderLabel(): string
    {
        return $this->sender_name ?: $this->sender_email;
    }

    public function listDateLabel(): string
    {
        return match (true) {
            $this->received_at->isToday() => $this->received_at->format('H:i'),
            $this->received_at->isCurrentYear() => $this->received_at->format('d M'),
            default => $this->received_at->format('d M Y'),
        };
    }

    public function isReplied(): bool
    {
        return $this->replied_at !== null;
    }

    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('received_at')->orderByDesc('id');
    }

    public function scopeHighestPriorityFirst(Builder $query): void
    {
        // Unscored mail sorts after scored mail, newest first inside each score.
        $query->orderByRaw('priority_score is null')
            ->orderByDesc('priority_score')
            ->orderByDesc('received_at');
    }
}
