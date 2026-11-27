<?php

namespace App\Exceptions;

class AiNotConfiguredException extends MailMindException
{
    public function __construct(string $message = 'AI is not configured on this server. Set AI_PROVIDER and AI_API_KEY in .env.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ai_not_configured';
    }

    public function status(): int
    {
        return 503;
    }
}
