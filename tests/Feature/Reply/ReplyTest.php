<?php

namespace Tests\Feature\Reply;

use App\Models\Email;
use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeGmail;
use Tests\Support\FakeLlm;
use Tests\TestCase;

class ReplyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private FakeGmail $gmail;

    private FakeLlm $llm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Neha Kapoor']);
        GmailAccount::factory()->for($this->user)->create(['google_email' => 'neha@gmail.com']);
        $this->gmail = FakeGmail::install();
        $this->llm = FakeLlm::install();
    }

    public function test_ai_writes_a_draft(): void
    {
        $email = Email::factory()->for($this->user)->withBody('Can we meet on Monday at 10?')->create();
        $this->llm->answer(['reply' => "Hi,\n\nMonday at 10 works for me.\n\nNeha"]);

        $this->actingAs($this->user)
            ->postJson("/emails/{$email->id}/reply/draft")
            ->assertOk()
            ->assertJson(['reply' => "Hi,\n\nMonday at 10 works for me.\n\nNeha"]);

        $this->assertStringContainsString('Can we meet on Monday at 10?', $this->llm->lastUserPrompt());
        $this->assertStringContainsString('Write a reply from Neha Kapoor', $this->llm->lastUserPrompt());
    }

    public function test_ai_improves_the_users_draft(): void
    {
        $email = Email::factory()->for($this->user)->withBody()->create();
        $this->llm->answer(['reply' => 'Polished text']);

        $this->actingAs($this->user)
            ->postJson("/emails/{$email->id}/reply/draft", ['draft' => 'ok monday fine'])
            ->assertJson(['reply' => 'Polished text']);

        $this->assertStringContainsString("Improve this draft from Neha Kapoor. Keep its meaning and anything specific it says:\n\nok monday fine", $this->llm->lastUserPrompt());
    }

    public function test_draft_errors_are_reported_cleanly(): void
    {
        $email = Email::factory()->for($this->user)->withBody()->create();

        $this->llm->answerWithText('nope')->answerWithText('still nope');
        $this->actingAs($this->user)->postJson("/emails/{$email->id}/reply/draft")
            ->assertStatus(502)->assertJson(['error' => 'ai_bad_response']);

        $this->llm->rateLimit();
        $this->actingAs($this->user)->postJson("/emails/{$email->id}/reply/draft")
            ->assertStatus(429)->assertJson(['error' => 'ai_rate_limited']);
    }

    public function test_reply_is_sent_in_the_same_thread(): void
    {
        $email = Email::factory()->for($this->user)->create([
            'subject' => 'Project kickoff',
            'sender_email' => 'rahul@example.com',
            'reply_to_email' => 'team@example.com',
            'gmail_thread_id' => 'thread-77',
            'message_id_header' => '<original-77@example.com>',
            'references_header' => '<first@example.com> <second@example.com>',
        ]);

        $this->actingAs($this->user)
            ->postJson("/emails/{$email->id}/reply", ['body' => 'Sounds good, see you there.', 'was_ai_generated' => true])
            ->assertCreated()
            ->assertJsonPath('reply.body', 'Sounds good, see you there.');

        $sent = $this->gmail->sentMessages[0];
        // Long headers are folded onto several lines, unfold them before matching.
        $raw = preg_replace("/\r\n[ \t]+/", ' ', base64_decode(strtr($sent['raw'], '-_', '+/')));

        $this->assertSame('thread-77', $sent['threadId']);
        $this->assertStringContainsString('In-Reply-To: <original-77@example.com>', $raw);
        $this->assertStringContainsString('References: <first@example.com> <second@example.com> <original-77@example.com>', $raw);
        $this->assertStringContainsString('Subject: Re: Project kickoff', $raw);
        $this->assertStringContainsString('To: team@example.com', $raw);
        $this->assertStringContainsString('neha@gmail.com', $raw);

        $email->refresh();
        $this->assertNotNull($email->replied_at);
        $this->assertTrue($email->replies()->first()->was_ai_generated);
        $this->assertSame('sent-1', $email->replies()->first()->gmail_message_id);
    }

    public function test_existing_re_prefix_is_not_doubled(): void
    {
        $email = Email::factory()->for($this->user)->create(['subject' => 'RE: Invoice 42']);

        $this->actingAs($this->user)->postJson("/emails/{$email->id}/reply", ['body' => 'Paid.'])->assertCreated();

        $raw = base64_decode(strtr($this->gmail->sentMessages[0]['raw'], '-_', '+/'));
        $this->assertStringContainsString('Subject: RE: Invoice 42', $raw);
        $this->assertStringNotContainsString('Re: RE:', $raw);
    }

    public function test_nobody_can_reply_to_someone_elses_mail(): void
    {
        $foreign = Email::factory()->withBody()->create();

        $this->actingAs($this->user)->postJson("/emails/{$foreign->id}/reply", ['body' => 'Hi'])->assertNotFound();
        $this->actingAs($this->user)->postJson("/emails/{$foreign->id}/reply/draft")->assertNotFound();

        $this->assertSame([], $this->gmail->sentMessages);
        $this->assertSame([], $this->llm->requests);
        $this->assertNull($foreign->fresh()->replied_at);
    }

    public function test_mail_without_a_valid_sender_cannot_be_replied_to(): void
    {
        $email = Email::factory()->for($this->user)->create(['sender_email' => 'unknown', 'reply_to_email' => null]);

        $this->actingAs($this->user)->postJson("/emails/{$email->id}/reply", ['body' => 'Hi'])
            ->assertStatus(422)
            ->assertJson(['error' => 'reply_recipient_missing']);

        $this->assertSame([], $this->gmail->sentMessages);
    }

    public function test_reply_body_is_required(): void
    {
        $email = Email::factory()->for($this->user)->create();

        $this->actingAs($this->user)->postJson("/emails/{$email->id}/reply", ['body' => ''])->assertJsonValidationErrors('body');
        $this->assertSame([], $this->gmail->sentMessages);
    }

    public function test_replied_mail_shows_in_replied_tab_and_detail(): void
    {
        $email = Email::factory()->for($this->user)->create(['subject' => 'Thread to answer']);

        $this->actingAs($this->user)->postJson("/emails/{$email->id}/reply", ['body' => 'Done.']);

        $this->actingAs($this->user)->get('/?tab=replied')->assertSee('Thread to answer');
        $this->actingAs($this->user)->getJson("/emails/{$email->id}")->assertJsonPath('data.replies.0.body', 'Done.');
    }
}
