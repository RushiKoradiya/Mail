<?php

namespace App\Models;

use Database\Factories\GmailAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['google_email', 'access_token', 'refresh_token', 'token_expires_at', 'granted_scopes', 'needs_reconnect', 'last_synced_at'])]
#[Hidden(['access_token', 'refresh_token'])]
class GmailAccount extends Model
{
    /** @use HasFactory<GmailAccountFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'needs_reconnect' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function accessTokenExpiresSoon(): bool
    {
        return $this->token_expires_at === null || $this->token_expires_at->subSeconds(60)->isPast();
    }

    public function markAsNeedingReconnect(): void
    {
        $this->forceFill(['needs_reconnect' => true])->save();
    }
}
