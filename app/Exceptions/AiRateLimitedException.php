<?php

namespace App\Exceptions;

class AiRateLimitedException extends MailMindException
{
    public function __construct(string $message = 'The AI provider is busy right now. Try again in a minute.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ai_rate_limited';
    }

    public function status(): int
    {
        return 429;
    }
}
