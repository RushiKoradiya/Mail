<?php

namespace App\Exceptions;

class AiRequestException extends MailMindException
{
    public function __construct(string $message = 'The AI service did not answer. Try again shortly.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ai_unavailable';
    }

    public function status(): int
    {
        return 502;
    }
}
