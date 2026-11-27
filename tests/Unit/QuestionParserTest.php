<?php

namespace Tests\Unit;

use App\Enums\MailCategory;
use App\Services\Assistant\QuestionParser;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class QuestionParserTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_topic_question_becomes_keywords(): void
    {
        $filters = (new QuestionParser)->parse('Show mails about invoices');

        $this->assertSame(['invoice'], $filters->keywords);
        $this->assertSame([], $filters->senderTerms);
        $this->assertNull($filters->receivedFrom);
    }

    public function test_sender_and_last_week_are_detected(): void
    {
        CarbonImmutable::setTestNow('2026-11-27 12:00:00');

        $filters = (new QuestionParser)->parse('What did Rahul send last week?');

        $this->assertSame(['Rahul'], $filters->senderTerms);
        $this->assertSame([], $filters->keywords);
        $this->assertSame('2026-11-16', $filters->receivedFrom->toDateString());
        $this->assertSame('2026-11-22', $filters->receivedUntil->toDateString());
    }

    public function test_from_with_a_date_word_is_not_a_sender(): void
    {
        $filters = (new QuestionParser)->parse('mails from last month about the flight booking');

        $this->assertSame([], $filters->senderTerms);
        $this->assertSame(['flight', 'booking'], $filters->keywords);
        $this->assertNotNull($filters->receivedFrom);
    }

    public function test_flags_and_category(): void
    {
        $filters = (new QuestionParser)->parse('urgent promotions I have not replied to in the last 3 days');

        $this->assertTrue($filters->highPriorityOnly);
        $this->assertTrue($filters->unrepliedOnly);
        $this->assertSame(MailCategory::Promotions, $filters->category);
        $this->assertNotNull($filters->receivedFrom);
        $this->assertSame([], $filters->keywords);
    }

    public function test_plain_question_has_no_filters(): void
    {
        $this->assertTrue((new QuestionParser)->parse('what is in my inbox?')->isEmpty());
    }
}
