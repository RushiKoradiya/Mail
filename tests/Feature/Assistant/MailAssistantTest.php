<?php

namespace Tests\Feature\Assistant;

use App\Models\Email;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeLlm;
use Tests\TestCase;

class MailAssistantTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private FakeLlm $llm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->llm = FakeLlm::install();
    }

    public function test_only_prefiltered_candidates_are_sent_to_the_model(): void
    {
        $invoice = Email::factory()->for($this->user)->withBody('BODY SHOULD NOT LEAVE THE SERVER')
            ->create(['subject' => 'Invoice INV-204 for November']);
        Email::factory()->for($this->user)->create(['subject' => 'Team offsite photos']);
        Email::factory()->create(['subject' => 'Invoice from another account']);

        $this->llm->answer(['answer' => 'You have one invoice, INV-204.', 'email_ids' => [$invoice->id]]);

        $this->actingAs($this->user)
            ->postJson('/assistant/ask', ['question' => 'show mails about invoices'])
            ->assertOk()
            ->assertJson(['answer' => 'You have one invoice, INV-204.', 'used_ai' => true])
            ->assertJsonCount(1, 'emails')
            ->assertJsonPath('emails.0.id', $invoice->id)
            ->assertJsonPath('emails.0.detail_url', route('emails.show', $invoice));

        $prompt = $this->llm->lastUserPrompt();
        $this->assertStringContainsString('Invoice INV-204', $prompt);
        $this->assertStringNotContainsString('Team offsite', $prompt);
        $this->assertStringNotContainsString('another account', $prompt);
        $this->assertStringNotContainsString('BODY SHOULD NOT LEAVE', $prompt);
    }

    public function test_sender_and_date_questions_are_filtered_on_the_server(): void
    {
        $this->travelTo('2026-11-27 12:00:00');

        Email::factory()->for($this->user)->create(['sender_name' => 'Rahul Mehta', 'subject' => 'Budget draft', 'received_at' => '2026-11-18 09:00:00']);
        Email::factory()->for($this->user)->create(['sender_name' => 'Rahul Mehta', 'subject' => 'Old thing', 'received_at' => '2026-10-01 09:00:00']);
        Email::factory()->for($this->user)->create(['sender_name' => 'Priya', 'subject' => 'Other person', 'received_at' => '2026-11-18 10:00:00']);

        $this->llm->answer(['answer' => 'Rahul sent the budget draft.', 'email_ids' => []]);

        $this->actingAs($this->user)->postJson('/assistant/ask', ['question' => 'What did Rahul send last week?'])->assertOk();

        $prompt = $this->llm->lastUserPrompt();
        $this->assertStringContainsString('Budget draft', $prompt);
        $this->assertStringNotContainsString('Old thing', $prompt);
        $this->assertStringNotContainsString('Other person', $prompt);
    }

    public function test_ids_the_model_invents_are_dropped(): void
    {
        $mine = Email::factory()->for($this->user)->create(['subject' => 'Invoice 1']);
        $foreign = Email::factory()->create(['subject' => 'Invoice 2']);

        $this->llm->answer(['answer' => 'Two invoices.', 'email_ids' => [$mine->id, $foreign->id, 'drop table']]);

        $this->actingAs($this->user)
            ->postJson('/assistant/ask', ['question' => 'invoices'])
            ->assertJsonCount(1, 'emails')
            ->assertJsonPath('emails.0.id', $mine->id);
    }

    public function test_no_match_answers_without_calling_the_model(): void
    {
        Email::factory()->for($this->user)->create(['subject' => 'Lunch plans']);

        $this->actingAs($this->user)
            ->postJson('/assistant/ask', ['question' => 'anything about kubernetes?'])
            ->assertOk()
            ->assertJson(['used_ai' => false, 'emails' => []]);

        $this->assertSame([], $this->llm->requests);
    }

    public function test_ai_failure_falls_back_to_plain_search_results(): void
    {
        Email::factory()->for($this->user)->create(['subject' => 'Invoice due Friday']);
        $this->llm->rateLimit();

        $this->actingAs($this->user)
            ->postJson('/assistant/ask', ['question' => 'invoices'])
            ->assertOk()
            ->assertJson(['used_ai' => false])
            ->assertJsonCount(1, 'emails');
    }

    public function test_question_is_validated(): void
    {
        $this->actingAs($this->user)->postJson('/assistant/ask', ['question' => ''])->assertJsonValidationErrors('question');
        $this->actingAs($this->user)->postJson('/assistant/ask', ['question' => str_repeat('a', 501)])->assertJsonValidationErrors('question');
    }
}
