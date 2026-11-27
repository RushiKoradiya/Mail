<?php

namespace Tests\Support;

class GmailFixtures
{
    public static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /**
     * A Gmail "full" format message with a text and an HTML part.
     */
    public static function message(string $id, array $overrides = []): array
    {
        $from = $overrides['from'] ?? 'Rahul Mehta <rahul@example.com>';
        $subject = $overrides['subject'] ?? "Subject for {$id}";
        $text = $overrides['text'] ?? "Plain body of {$id}";
        $html = $overrides['html'] ?? "<p>HTML body of <b>{$id}</b></p>";
        $labels = $overrides['labels'] ?? ['INBOX', 'CATEGORY_PERSONAL'];
        $internalDate = $overrides['internalDate'] ?? (string) (now()->subDays(1)->getTimestampMs());

        $headers = [
            ['name' => 'From', 'value' => $from],
            ['name' => 'To', 'value' => 'owner@gmail.com'],
            ['name' => 'Subject', 'value' => $subject],
            ['name' => 'Message-ID', 'value' => "<{$id}@mail.example.com>"],
            ['name' => 'Date', 'value' => 'Mon, 23 Nov 2026 10:00:00 +0000'],
        ];

        if (isset($overrides['references'])) {
            $headers[] = ['name' => 'References', 'value' => $overrides['references']];
        }

        if (isset($overrides['reply_to'])) {
            $headers[] = ['name' => 'Reply-To', 'value' => $overrides['reply_to']];
        }

        return [
            'id' => $id,
            'threadId' => $overrides['threadId'] ?? "thread-{$id}",
            'labelIds' => $labels,
            'snippet' => $overrides['snippet'] ?? "Snippet &amp; preview of {$id}",
            'internalDate' => $internalDate,
            'payload' => [
                'mimeType' => 'multipart/mixed',
                'headers' => $headers,
                'parts' => [
                    [
                        'mimeType' => 'multipart/alternative',
                        'parts' => [
                            [
                                'mimeType' => 'text/plain',
                                'headers' => [['name' => 'Content-Type', 'value' => 'text/plain; charset="UTF-8"']],
                                'body' => ['data' => self::encode($text)],
                            ],
                            [
                                'mimeType' => 'text/html',
                                'headers' => [['name' => 'Content-Type', 'value' => 'text/html; charset="UTF-8"']],
                                'body' => ['data' => self::encode($html)],
                            ],
                        ],
                    ],
                    [
                        'mimeType' => 'text/plain',
                        'filename' => 'notes.txt',
                        'body' => ['attachmentId' => 'att-1', 'size' => 10],
                    ],
                ],
            ],
        ];
    }
}
