<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'body', 'was_ai_generated', 'gmail_message_id', 'sent_at'])]
class Reply extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'was_ai_generated' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function email(): BelongsTo
    {
        return $this->belongsTo(Email::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
