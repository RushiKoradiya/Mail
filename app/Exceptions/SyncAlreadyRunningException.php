<?php

namespace App\Exceptions;

class SyncAlreadyRunningException extends MailMindException
{
    public function __construct()
    {
        parent::__construct('A sync is already running for your account.');
    }

    public function errorCode(): string
    {
        return 'sync_in_progress';
    }

    public function status(): int
    {
        return 409;
    }
}
