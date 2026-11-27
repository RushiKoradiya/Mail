<?php

namespace Tests\Feature\Ai;

use App\Enums\AnalysisStatus;
use App\Enums\PriorityLevel;
use App\Models\Email;
use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeGmail;
use Tests\Support\FakeLlm;
use Tests\TestCase;

class EmailAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private FakeGmail $gmail;

    private FakeLlm $llm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        GmailAccount::factory()->for($this->user)->create();
        $this->gmail = FakeGmail::install();
        $this->llm = FakeLlm::install();
    }

    public function test_sync_stores_summary_and_priority(): void
    {
        $this->gmail->addMessage('msg-1', ['subject' => 'Invoice overdue', 'text' => 'Please pay invoice 42 by Friday.']);
        $this->llm->answer(['summary' => 'Invoice 42 is overdue, pay by Friday.', 'priority_score' => 85]);

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m'])->assertJson(['analysed' => 1]);

        $email = $this->user->emails()->first();
        $this->assertSame('Invoice 42 is overdue, pay by Friday.', $email->summary);
        $this->assertSame(85, $email->priority_score);
        $this->assertSame(PriorityLevel::High, $email->priorityLevel());
        $this->assertSame(AnalysisStatus::Analysed, $email->analysis_status);

        $this->assertStringContainsString('Subject: Invoice overdue', $this->llm->lastUserPrompt());
        $this->assertStringContainsString('Please pay invoice 42', $this->llm->lastUserPrompt());
        $this->assertSame(['type' => 'json_object'], $this->llm->requests[0]['response_format']);
    }

    public function test_bad_json_is_retried_once(): void
    {
        $this->gmail->addMessage('msg-1');
        $this->llm->answerWithText('Sure! Here is the summary you asked for.')
            ->answer(['summary' => 'Second try worked.', 'priority_score' => '45']);

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m'])->assertOk();

        $email = $this->user->emails()->first();
        $this->assertSame('Second try worked.', $email->summary);
        $this->assertSame(45, $email->priority_score);
        $this->assertCount(2, $this->llm->requests);
    }

    public function test_two_bad_answers_store_the_default(): void
    {
        $this->gmail->addMessage('msg-1', ['snippet' => 'Team lunch moved to 1pm']);
        $this->llm->answerWithText('not json')->answer(['summary' => '', 'priority_score' => 'high']);

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m'])->assertOk();

        $email = $this->user->emails()->first();
        $this->assertSame(AnalysisStatus::Fallback, $email->analysis_status);
        $this->assertSame('Team lunch moved to 1pm', $email->summary);
        $this->assertSame(40, $email->priority_score);
    }

    public function test_rate_limit_never_breaks_the_sync(): void
    {
        $this->gmail->addMessage('msg-1')->addMessage('msg-2')->addMessage('msg-3');
        $this->llm->answer(['summary' => 'First one.', 'priority_score' => 20])->rateLimit();

        $response = $this->actingAs($this->user)->postJson('/sync', ['range' => '1m']);

        $response->assertOk()->assertJson(['stored' => 3, 'analysed' => 1]);
        $this->assertStringContainsString('rate limiting', $response->json('message'));
        $this->assertSame(2, $this->user->emails()->where('analysis_status', 'pending')->count());
        $this->assertCount(2, $this->llm->requests);
    }

    public function test_provider_outage_leaves_mail_pending(): void
    {
        $this->gmail->addMessage('msg-1');
        $this->llm->serverError();

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m'])->assertOk()->assertJson(['stored' => 1, 'analysed' => 0]);

        $this->assertSame(AnalysisStatus::Pending, $this->user->emails()->first()->analysis_status);
    }

    public function test_only_the_newest_pending_mails_are_analysed(): void
    {
        config(['mailmind.ai.analyse_per_sync' => 2]);

        Email::factory()->for($this->user)->create(['received_at' => now()->subDays(10), 'gmail_message_id' => 'old']);
        Email::factory()->for($this->user)->create(['received_at' => now()->subDay(), 'gmail_message_id' => 'new-1']);
        Email::factory()->for($this->user)->create(['received_at' => now(), 'gmail_message_id' => 'new-2']);

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m'])->assertJson(['analysed' => 2]);

        $this->assertSame(AnalysisStatus::Pending, $this->user->emails()->where('gmail_message_id', 'old')->first()->analysis_status);
    }

    public function test_score_is_clamped_and_long_body_is_cut(): void
    {
        config(['mailmind.ai.body_characters' => 100]);
        $this->gmail->addMessage('msg-1', ['text' => str_repeat('word ', 500)]);
        $this->llm->answer(['summary' => 'Loud.', 'priority_score' => 250]);

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m']);

        $this->assertSame(100, $this->user->emails()->first()->priority_score);
        $this->assertLessThan(400, strlen($this->llm->lastUserPrompt()));
    }

    public function test_missing_api_key_skips_ai(): void
    {
        config(['ai.api_key' => null]);
        $this->gmail->addMessage('msg-1');

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m'])->assertJson(['stored' => 1, 'analysed' => 0]);

        $this->assertCount(0, $this->llm->requests);
    }
}
