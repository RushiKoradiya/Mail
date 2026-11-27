<?php

namespace App\Exceptions;

class GmailRequestException extends MailMindException
{
    public function __construct(public readonly int $gmailStatus, string $message = 'Gmail did not respond as expected. Please try again.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->gmailStatus === 429 ? 'gmail_rate_limited' : 'gmail_unavailable';
    }

    public function status(): int
    {
        return 502;
    }
}
