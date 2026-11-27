<?php

namespace App\Exceptions;

class GmailNotConnectedException extends MailMindException
{
    public function __construct()
    {
        parent::__construct('Connect your Gmail account first.');
    }

    public function errorCode(): string
    {
        return 'gmail_not_connected';
    }

    public function status(): int
    {
        return 409;
    }
}
