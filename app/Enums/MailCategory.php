<?php

namespace App\Enums;

enum MailCategory: string
{
    case Primary = 'primary';
    case Promotions = 'promotions';
    case Social = 'social';
    case Updates = 'updates';
    case Forums = 'forums';
    case Spam = 'spam';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * @param  array<int, string>  $labelIds
     */
    public static function fromGmailLabels(array $labelIds): self
    {
        if (in_array('SPAM', $labelIds, true)) {
            return self::Spam;
        }

        return match (true) {
            in_array('CATEGORY_PROMOTIONS', $labelIds, true) => self::Promotions,
            in_array('CATEGORY_SOCIAL', $labelIds, true) => self::Social,
            in_array('CATEGORY_UPDATES', $labelIds, true) => self::Updates,
            in_array('CATEGORY_FORUMS', $labelIds, true) => self::Forums,
            default => self::Primary,
        };
    }
}
