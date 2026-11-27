<?php

namespace App\Services\Gmail;

use App\Enums\MailCategory;
use Carbon\CarbonImmutable;

final readonly class ParsedGmailMessage
{
    /**
     * @param  array<int, string>  $labelIds
     */
    public function __construct(
        public string $gmailMessageId,
        public string $gmailThreadId,
        public ?string $messageIdHeader,
        public ?string $referencesHeader,
        public ?string $senderName,
        public string $senderEmail,
        public ?string $replyToEmail,
        public ?string $toRecipients,
        public ?string $subject,
        public ?string $snippet,
        public MailCategory $category,
        public array $labelIds,
        public CarbonImmutable $receivedAt,
        public ?string $bodyText,
        public ?string $bodyHtml,
    ) {}
}
