<?php

namespace App\Services\Gmail;

use App\Enums\MailCategory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Throwable;
use ValueError;

class GmailMessageParser
{
    /**
     * @param  array<string, mixed>  $message  A Gmail API message in "full" format.
     */
    public function parse(array $message): ParsedGmailMessage
    {
        $payload = $message['payload'] ?? [];
        $headers = $this->headersOf($payload);
        $labelIds = $message['labelIds'] ?? [];

        [$senderName, $senderEmail] = $this->splitAddress($headers['from'] ?? '');
        [, $replyToEmail] = $this->splitAddress($headers['reply-to'] ?? '');

        $bodies = ['text/plain' => null, 'text/html' => null];
        $this->collectBodies($payload, $bodies);

        return new ParsedGmailMessage(
            gmailMessageId: $message['id'],
            gmailThreadId: $message['threadId'] ?? $message['id'],
            messageIdHeader: $this->headerOrNull($headers['message-id'] ?? null, 998),
            referencesHeader: $headers['references'] ?? null,
            senderName: $this->limit($senderName, 255),
            senderEmail: $this->limit($senderEmail ?: 'unknown', 255),
            replyToEmail: $replyToEmail ? $this->limit($replyToEmail, 255) : null,
            toRecipients: $headers['to'] ?? null,
            subject: $this->limit($headers['subject'] ?? null, 500),
            snippet: $this->limit(html_entity_decode($message['snippet'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'), 500),
            category: MailCategory::fromGmailLabels($labelIds),
            labelIds: $labelIds,
            receivedAt: $this->receivedAt($message, $headers),
            bodyText: $bodies['text/plain'],
            bodyHtml: $bodies['text/html'],
        );
    }

    /**
     * @return array<string, string> Header names are lower cased. The first value wins.
     */
    private function headersOf(array $part): array
    {
        $headers = [];

        foreach ($part['headers'] ?? [] as $header) {
            $name = strtolower($header['name'] ?? '');

            if ($name !== '' && ! isset($headers[$name])) {
                $headers[$name] = $this->decodeHeader((string) ($header['value'] ?? ''));
            }
        }

        return $headers;
    }

    /**
     * Picks the first text/plain and text/html parts, skipping attachments.
     *
     * @param  array{"text/plain": ?string, "text/html": ?string}  $bodies
     */
    private function collectBodies(array $part, array &$bodies): void
    {
        $mimeType = strtolower($part['mimeType'] ?? '');
        $isAttachment = ($part['filename'] ?? '') !== '';

        if (! $isAttachment && array_key_exists($mimeType, $bodies) && $bodies[$mimeType] === null && isset($part['body']['data'])) {
            $headers = $this->headersOf($part);
            $bodies[$mimeType] = $this->decodeBody($part['body']['data'], $headers['content-type'] ?? '');
        }

        foreach ($part['parts'] ?? [] as $childPart) {
            $this->collectBodies($childPart, $bodies);
        }
    }

    private function decodeBody(string $data, string $contentType): string
    {
        $decoded = base64_decode(strtr($data, '-_', '+/')) ?: '';

        $charset = preg_match('/charset="?([\w\-]+)"?/i', $contentType, $matches) ? strtoupper($matches[1]) : 'UTF-8';

        if ($charset !== 'UTF-8' && $charset !== 'US-ASCII') {
            try {
                $decoded = mb_convert_encoding($decoded, 'UTF-8', $charset);
            } catch (ValueError) {
                // Unknown charset label. Keep the bytes and let the clean up below fix them.
            }
        }

        return mb_scrub($decoded, 'UTF-8');
    }

    private function decodeHeader(string $value): string
    {
        if (str_contains($value, '=?')) {
            $value = iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $value;
        }

        return trim(mb_scrub($value, 'UTF-8'));
    }

    /**
     * Reads the first address of a header such as From or Reply-To. Handles
     * "Name <addr>", "addr (Name)", quoted names with commas and address lists.
     *
     * @return array{0: ?string, 1: ?string} name and email, email is null when invalid
     */
    private function splitAddress(string $value): array
    {
        $first = trim($this->firstListEntry($value));

        if ($first === '') {
            return [null, null];
        }

        if (preg_match('/^(.*)<([^>]+)>\s*$/s', $first, $matches)) {
            $name = trim($matches[1], " \t\"'");
            $email = trim($matches[2]);
        } elseif (preg_match('/^(\S+@\S+)\s*\((.*)\)\s*$/', $first, $matches)) {
            $email = $matches[1];
            $name = trim($matches[2]);
        } else {
            $email = $first;
            $name = '';
        }

        $email = strtolower($email);

        return [
            $name !== '' ? $name : null,
            filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
        ];
    }

    private function firstListEntry(string $value): string
    {
        $inQuotes = false;
        $angleDepth = 0;

        foreach (mb_str_split($value) as $position => $character) {
            match (true) {
                $character === '"' => $inQuotes = ! $inQuotes,
                $character === '<' && ! $inQuotes => $angleDepth++,
                $character === '>' && ! $inQuotes => $angleDepth = max(0, $angleDepth - 1),
                default => null,
            };

            if ($character === ',' && ! $inQuotes && $angleDepth === 0) {
                return mb_substr($value, 0, $position);
            }
        }

        return $value;
    }

    private function receivedAt(array $message, array $headers): CarbonImmutable
    {
        if (isset($message['internalDate'])) {
            return CarbonImmutable::createFromTimestampMs((int) $message['internalDate']);
        }

        try {
            return CarbonImmutable::parse($headers['date'] ?? 'now');
        } catch (Throwable) {
            return CarbonImmutable::now();
        }
    }

    /**
     * Threading headers are useless once cut, so an oversized one is dropped instead.
     */
    private function headerOrNull(?string $value, int $maxLength): ?string
    {
        return $value !== null && mb_strlen($value) <= $maxLength ? $value : null;
    }

    private function limit(?string $value, int $length): ?string
    {
        return $value === null ? null : Str::limit($value, $length - 3, '...');
    }
}
