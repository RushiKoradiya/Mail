<?php

namespace Tests\Unit;

use App\Enums\MailCategory;
use App\Services\Gmail\GmailMessageParser;
use PHPUnit\Framework\TestCase;
use Tests\Support\GmailFixtures;

class GmailMessageParserTest extends TestCase
{
    public function test_it_reads_headers_and_both_bodies_and_skips_attachments(): void
    {
        $message = GmailFixtures::message('abc', [
            'from' => '"Asha Rao" <Asha@Example.com>',
            'reply_to' => 'billing@example.com',
            'references' => '<one@example.com>',
        ]);

        $parsed = (new GmailMessageParser)->parse($message);

        $this->assertSame('Asha Rao', $parsed->senderName);
        $this->assertSame('asha@example.com', $parsed->senderEmail);
        $this->assertSame('billing@example.com', $parsed->replyToEmail);
        $this->assertSame('<abc@mail.example.com>', $parsed->messageIdHeader);
        $this->assertSame('<one@example.com>', $parsed->referencesHeader);
        $this->assertSame('Plain body of abc', $parsed->bodyText);
        $this->assertSame(MailCategory::Primary, $parsed->category);
    }

    public function test_it_converts_a_latin1_single_part_body(): void
    {
        $message = [
            'id' => 'latin',
            'threadId' => 'latin',
            'labelIds' => ['INBOX', 'CATEGORY_UPDATES'],
            'internalDate' => '1764240000000',
            'payload' => [
                'mimeType' => 'text/plain',
                'headers' => [
                    ['name' => 'From', 'value' => 'news@example.com'],
                    ['name' => 'Content-Type', 'value' => 'text/plain; charset=ISO-8859-1'],
                ],
                'body' => ['data' => GmailFixtures::encode(mb_convert_encoding('Café ouvert', 'ISO-8859-1', 'UTF-8'))],
            ],
        ];

        $parsed = (new GmailMessageParser)->parse($message);

        $this->assertSame('Café ouvert', $parsed->bodyText);
        $this->assertNull($parsed->bodyHtml);
        $this->assertNull($parsed->senderName);
        $this->assertSame('news@example.com', $parsed->senderEmail);
        $this->assertSame(MailCategory::Updates, $parsed->category);
        $this->assertSame(1764240000, $parsed->receivedAt->getTimestamp());
    }

    public function test_address_lists_comments_and_quoted_commas(): void
    {
        $parser = new GmailMessageParser;

        $listed = $parser->parse(GmailFixtures::message('a', ['from' => '"Doe, John" <John@x.com>, other@y.com', 'reply_to' => 'first@x.com, second@y.com']));
        $this->assertSame('Doe, John', $listed->senderName);
        $this->assertSame('john@x.com', $listed->senderEmail);
        $this->assertSame('first@x.com', $listed->replyToEmail);

        $comment = $parser->parse(GmailFixtures::message('b', ['from' => 'noreply@x.com (Foo Bar)']));
        $this->assertSame('Foo Bar', $comment->senderName);
        $this->assertSame('noreply@x.com', $comment->senderEmail);

        $broken = $parser->parse(GmailFixtures::message('c', ['from' => 'Undisclosed recipients:;', 'reply_to' => 'not an address']));
        $this->assertSame('unknown', $broken->senderEmail);
        $this->assertNull($broken->replyToEmail);
    }

    public function test_oversized_message_id_is_dropped_rather_than_cut(): void
    {
        $message = GmailFixtures::message('long');
        $message['payload']['headers'][3]['value'] = '<'.str_repeat('a', 1200).'@x.com>';

        $this->assertNull((new GmailMessageParser)->parse($message)->messageIdHeader);
    }

    public function test_spam_label_wins_over_category_labels(): void
    {
        $this->assertSame(MailCategory::Spam, MailCategory::fromGmailLabels(['CATEGORY_PROMOTIONS', 'SPAM']));
        $this->assertSame(MailCategory::Forums, MailCategory::fromGmailLabels(['CATEGORY_FORUMS']));
        $this->assertSame(MailCategory::Primary, MailCategory::fromGmailLabels([]));
    }
}
