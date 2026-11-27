<?php

namespace App\Services\Ai;

use App\Models\Email;
use Illuminate\Support\Str;

/**
 * Turns a stored mail into short plain text for a prompt, so token use stays predictable.
 */
class MailTextPreparer
{
    public function bodyFor(Email $email, ?int $characterLimit = null): string
    {
        $characterLimit ??= (int) config('mailmind.ai.body_characters');

        $body = $email->body?->body_text;

        if (blank($body) && filled($email->body?->body_html)) {
            $body = $this->htmlToText($email->body->body_html);
        }

        $body = trim(preg_replace('/\s+/u', ' ', (string) ($body ?: $email->snippet)));

        return Str::limit($body, $characterLimit, '...');
    }

    public function headerBlock(Email $email): string
    {
        $sender = $email->sender_name ? "{$email->sender_name} <{$email->sender_email}>" : $email->sender_email;

        return implode("\n", [
            "From: {$sender}",
            'Subject: '.($email->subject ?: '(no subject)'),
            'Date: '.$email->received_at->toDayDateTimeString(),
            'Gmail category: '.$email->category->label(),
        ]);
    }

    public function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style|head)\b[^>]*>.*?</\1>#is', ' ', $html);
        $html = preg_replace('#<(br|/p|/div|/tr|/li|/h\d)\b[^>]*>#i', "\n", $html);

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
