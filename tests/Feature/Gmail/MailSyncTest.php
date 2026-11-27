<?php

namespace Tests\Feature\Gmail;

use App\Enums\MailCategory;
use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeGmail;
use Tests\TestCase;

class MailSyncTest extends TestCase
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

    public function test_sync_stores_mail_with_bodies_and_category(): void
    {
        $this->gmail
            ->addMessage('msg-1', ['labels' => ['INBOX', 'CATEGORY_PROMOTIONS'], 'subject' => 'Big sale'])
            ->addMessage('msg-2', ['labels' => ['SPAM']]);

        $this->actingAs($this->user)
            ->postJson('/sync', ['range' => '3m'])
            ->assertOk()
            ->assertJson(['stored' => 2, 'has_more' => false]);

        $promo = $this->user->emails()->where('gmail_message_id', 'msg-1')->firstOrFail();
        $this->assertSame(MailCategory::Promotions, $promo->category);
        $this->assertSame('Big sale', $promo->subject);
        $this->assertSame('rahul@example.com', $promo->sender_email);
        $this->assertSame('Rahul Mehta', $promo->sender_name);
        $this->assertSame('thread-msg-1', $promo->gmail_thread_id);
        $this->assertSame('Snippet & preview of msg-1', $promo->snippet);
        $this->assertSame('Plain body of msg-1', $promo->body->body_text);
        $this->assertStringContainsString('<b>msg-1</b>', $promo->body->body_html);

        $this->assertSame(MailCategory::Spam, $this->user->emails()->where('gmail_message_id', 'msg-2')->first()->category);
        $this->assertStringContainsString('after:', $this->gmail->listQueries[0]);
        $this->assertStringContainsString('-in:trash', $this->gmail->listQueries[0]);
    }

    public function test_repeated_sync_does_not_store_duplicates(): void
    {
        $this->gmail->addMessage('msg-1')->addMessage('msg-2');

        $this->actingAs($this->user)->postJson('/sync', ['range' => 'all'])->assertJson(['stored' => 2]);
        $this->actingAs($this->user)->postJson('/sync', ['range' => 'all'])->assertJson(['stored' => 0]);

        $this->assertSame(2, $this->user->emails()->count());
        $this->assertStringNotContainsString('after:', $this->gmail->listQueries[0]);
    }

    public function test_sync_stops_at_the_cap_and_reports_more_remaining(): void
    {
        config(['mailmind.sync.cap_per_run' => 3]);

        foreach (range(1, 5) as $number) {
            $this->gmail->addMessage("msg-{$number}");
        }

        $this->actingAs($this->user)
            ->postJson('/sync', ['range' => 'all'])
            ->assertJson(['stored' => 3, 'has_more' => true]);

        $this->assertEqualsCanonicalizing(
            ['msg-1', 'msg-2', 'msg-3'],
            $this->user->emails()->pluck('gmail_message_id')->all()
        );

        $this->actingAs($this->user)
            ->postJson('/sync', ['range' => 'all'])
            ->assertJson(['stored' => 2, 'has_more' => false]);
    }

    public function test_big_mailbox_keeps_moving_back_past_the_page_budget(): void
    {
        config(['mailmind.sync.cap_per_run' => 2, 'mailmind.sync.list_page_size' => 2, 'mailmind.sync.max_list_pages' => 1]);

        foreach (range(1, 6) as $number) {
            $this->gmail->addMessage("msg-{$number}", ['internalDate' => (string) now()->subDays($number * 3)->getTimestampMs()]);
        }

        // The before: pass overlaps one day because Gmail dates are whole days, so a
        // tiny page can re-read one stored mail. What matters is that every click moves on.
        $syncs = 0;

        do {
            $response = $this->actingAs($this->user)->postJson('/sync', ['range' => 'all']);
            $this->assertGreaterThan(0, $response->json('stored'));
            $syncs++;
        } while ($response->json('has_more') && $syncs < 6);

        $this->assertSame(6, $this->user->emails()->count());
        $this->assertStringContainsString('before:', end($this->gmail->listQueries));
    }

    public function test_sync_form_without_javascript_redirects_with_a_message(): void
    {
        $this->gmail->addMessage('msg-1');

        $this->actingAs($this->user)->post('/sync', ['range' => '1m'])
            ->assertRedirect(route('mailbox'))
            ->assertSessionHas('status', 'Synced 1 new mail.');
    }

    public function test_one_broken_message_does_not_fail_the_sync(): void
    {
        $this->gmail->addMessage('msg-1')->addMessage('msg-2');
        $this->gmail->failingMessageIds = ['msg-2'];

        $this->actingAs($this->user)
            ->postJson('/sync', ['range' => '1m'])
            ->assertOk()
            ->assertJson(['stored' => 1, 'failed' => 1]);
    }

    public function test_revoked_token_asks_user_to_reconnect(): void
    {
        $this->user->gmailAccount->update(['token_expires_at' => now()->subMinute()]);
        $this->gmail->refreshTokenRevoked = true;
        $this->gmail->addMessage('msg-1');

        $this->actingAs($this->user)
            ->postJson('/sync', ['range' => '1m'])
            ->assertStatus(409)
            ->assertJson(['error' => 'gmail_reconnect_required']);

        $this->assertTrue($this->user->gmailAccount->fresh()->needs_reconnect);
        $this->assertSame('gmail_reconnect_required', $this->user->syncRuns()->first()->error_code);
    }

    public function test_expired_access_token_is_refreshed_before_calling_gmail(): void
    {
        $this->user->gmailAccount->update(['token_expires_at' => now()->subMinute()]);
        $this->gmail->addMessage('msg-1');

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m'])->assertOk();

        $this->assertSame(1, $this->gmail->refreshCalls);
        $this->assertSame('ya29.refreshed-1', $this->user->gmailAccount->fresh()->access_token);
    }

    public function test_a_401_triggers_one_refresh_and_retry(): void
    {
        $this->gmail->rejectAccessToken = true;
        $this->gmail->addMessage('msg-1');

        $this->actingAs($this->user)->postJson('/sync', ['range' => '1m'])->assertJson(['stored' => 1]);

        $this->assertSame(1, $this->gmail->refreshCalls);
    }

    public function test_sync_needs_a_connected_account_and_a_valid_range(): void
    {
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->postJson('/sync', ['range' => '1m'])
            ->assertStatus(409)
            ->assertJson(['error' => 'gmail_not_connected']);

        $this->actingAs($this->user)->postJson('/sync', ['range' => '2y'])->assertJsonValidationErrors('range');
    }
}
