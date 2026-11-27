<?php

namespace App\Exceptions;

class GoogleOAuthException extends MailMindException
{
    public function errorCode(): string
    {
        return 'google_oauth_failed';
    }
}
