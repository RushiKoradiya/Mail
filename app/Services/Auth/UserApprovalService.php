<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class UserApprovalService
{
    /**
     * ADMIN_EMAILS is the source of truth for admins, so it is re-applied on every
     * sign up and login: adding an email promotes someone, removing it demotes them.
     */
    public function applyAdminList(User $user): void
    {
        $user->is_admin = $user->isListedAsAdmin();

        if ($user->is_admin) {
            $user->approved_at ??= now();
        }

        if ($user->isDirty()) {
            $user->save();
        }
    }

    public function approve(User $user, User $approvedBy): void
    {
        if ($user->isApproved()) {
            return;
        }

        $user->forceFill([
            'approved_at' => now(),
            'approved_by' => $approvedBy->id,
        ])->save();
    }

    public function revoke(User $user, User $revokedBy): void
    {
        if ($user->is($revokedBy)) {
            throw ValidationException::withMessages([
                'user' => 'You cannot revoke your own access.',
            ]);
        }

        if ($user->isListedAsAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'This account is listed in ADMIN_EMAILS. Remove it there first.',
            ]);
        }

        $user->forceFill([
            'approved_at' => null,
            'approved_by' => null,
        ])->save();
    }
}
