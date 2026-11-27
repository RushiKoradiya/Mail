<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function gmailAccount(): HasOne
    {
        return $this->hasOne(GmailAccount::class);
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class);
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    /**
     * The env list is checked too, so removing an address takes effect without a fresh login.
     */
    public function isAdmin(): bool
    {
        return $this->is_admin && $this->isListedAsAdmin();
    }

    public function isListedAsAdmin(): bool
    {
        return in_array(strtolower($this->email), config('mailmind.admin_emails'), true);
    }
}
