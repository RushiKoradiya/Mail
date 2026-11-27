<?php

namespace App\Exceptions;

class InvalidAiResponseException extends MailMindException
{
    public function __construct(string $message = 'The AI answer could not be read. Try again.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ai_bad_response';
    }

    public function status(): int
    {
        return 502;
    }
}
