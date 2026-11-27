<?php

namespace App\Exceptions;

class ReplyNotSavedException extends MailMindException
{
    public function __construct()
    {
        parent::__construct('Your reply was sent from Gmail but MailMind could not save it. Check your Sent folder before sending again.');
    }

    public function errorCode(): string
    {
        return 'reply_not_saved';
    }

    public function status(): int
    {
        return 500;
    }
}
