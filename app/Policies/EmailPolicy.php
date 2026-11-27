<?php

namespace App\Policies;

use App\Models\Email;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EmailPolicy
{
    /**
     * Someone else's mail answers 404, so ids cannot be probed for existence.
     */
    public function view(User $user, Email $email): Response
    {
        return $user->id === $email->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function reply(User $user, Email $email): Response
    {
        return $this->view($user, $email);
    }
}
