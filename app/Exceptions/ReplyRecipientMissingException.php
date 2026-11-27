<?php

namespace App\Exceptions;

class ReplyRecipientMissingException extends MailMindException
{
    public function __construct()
    {
        parent::__construct('This mail has no valid sender address to reply to.');
    }

    public function errorCode(): string
    {
        return 'reply_recipient_missing';
    }
}
