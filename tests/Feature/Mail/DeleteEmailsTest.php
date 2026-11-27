<?php

namespace Tests\Feature\Mail;

use App\Models\Email;
use App\Models\EmailBody;
use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeGmail;
use Tests\TestCase;

class DeleteEmailsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private FakeGmail $gmail;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        GmailAccount::factory()->for($this->user)->create();
        $this->gmail = FakeGmail::install();
    }

    public function test_selected_mails_go_to_gmail_trash_and_leave_the_database(): void
    {
        $emails = Email::factory()->for($this->user)->withBody()->count(3)->create();
        $keep = Email::factory()->for($this->user)->create();

        $ids = $emails->pluck('id')->all();

        $this->actingAs($this->user)
            ->postJson('/emails/delete', ['ids' => $ids])
            ->assertOk()
            ->assertJson(['deleted' => $ids, 'failed' => [], 'not_found' => []]);

        $this->assertEqualsCanonicalizing($emails->pluck('gmail_message_id')->all(), $this->gmail->trashedIds);
        $this->assertSame([$keep->id], $this->user->emails()->pluck('id')->all());
        $this->assertSame(0, EmailBody::whereIn('email_id', $ids)->count());
    }

    public function test_other_users_mail_is_never_touched(): void
    {
        $mine = Email::factory()->for($this->user)->create();
        $theirs = Email::factory()->create();

        $this->actingAs($this->user)
            ->postJson('/emails/delete', ['ids' => [$mine->id, $theirs->id, 999999]])
            ->assertOk()
            ->assertJson(['deleted' => [$mine->id], 'not_found' => [$theirs->id, 999999]]);

        $this->assertNotNull($theirs->fresh());
        $this->assertNotContains($theirs->gmail_message_id, $this->gmail->trashedIds);
    }

    public function test_gmail_failures_are_reported_and_kept(): void
    {
        $ok = Email::factory()->for($this->user)->create();
        $broken = Email::factory()->for($this->user)->create();
        $this->gmail->failingMessageIds = [$broken->gmail_message_id];

        $this->actingAs($this->user)
            ->postJson('/emails/delete', ['ids' => [$ok->id, $broken->id]])
            ->assertOk()
            ->assertJson(['deleted' => [$ok->id], 'failed' => [$broken->id]]);

        $this->assertNull($ok->fresh());
        $this->assertNotNull($broken->fresh());
    }

    public function test_access_lost_halfway_still_reports_what_was_deleted(): void
    {
        config(['mailmind.sync.fetch_concurrency' => 2]);
        $emails = Email::factory()->for($this->user)->count(5)->create();
        $this->gmail->revokeAfterTrashing = 2;

        $response = $this->actingAs($this->user)
            ->postJson('/emails/delete', ['ids' => $emails->pluck('id')->all()])
            ->assertOk();

        $this->assertCount(2, $response->json('deleted'));
        $this->assertCount(3, $response->json('failed'));
        $this->assertSame(3, $this->user->emails()->count());
        $this->assertTrue($this->user->gmailAccount->fresh()->needs_reconnect);
    }

    public function test_more_than_the_limit_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson('/emails/delete', ['ids' => range(1, 201)])
            ->assertJsonValidationErrors('ids');

        $this->actingAs($this->user)->postJson('/emails/delete', ['ids' => []])->assertJsonValidationErrors('ids');
        $this->actingAs($this->user)->postJson('/emails/delete', ['ids' => ['abc']])->assertJsonValidationErrors('ids.0');
        $this->assertSame([], $this->gmail->trashedIds);
    }

    public function test_reconnect_needed_stops_the_delete(): void
    {
        $email = Email::factory()->for($this->user)->create();
        $this->user->gmailAccount->update(['token_expires_at' => now()->subMinute()]);
        $this->gmail->refreshTokenRevoked = true;

        $this->actingAs($this->user)
            ->postJson('/emails/delete', ['ids' => [$email->id]])
            ->assertStatus(409)
            ->assertJson(['error' => 'gmail_reconnect_required']);

        $this->assertNotNull($email->fresh());
    }
}
