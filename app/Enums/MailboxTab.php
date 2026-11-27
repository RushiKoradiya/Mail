<?php

namespace App\Enums;

enum MailboxTab: string
{
    case All = 'all';
    case Primary = 'primary';
    case Promotions = 'promotions';
    case Social = 'social';
    case Updates = 'updates';
    case Forums = 'forums';
    case Spam = 'spam';
    case Replied = 'replied';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function category(): ?MailCategory
    {
        return MailCategory::tryFrom($this->value);
    }
}
