<?php

namespace App\Exceptions;

class GmailReconnectRequiredException extends MailMindException
{
    public function __construct()
    {
        parent::__construct('Google no longer accepts the saved access. Please reconnect Gmail.');
    }

    public function errorCode(): string
    {
        return 'gmail_reconnect_required';
    }

    public function status(): int
    {
        return 409;
    }
}
