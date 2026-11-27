<?php

namespace Tests\Feature\Mail;

use App\Enums\MailCategory;
use App\Models\Email;
use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MailboxTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        GmailAccount::factory()->for($this->user)->create();
    }

    public function test_list_shows_only_the_users_own_mail(): void
    {
        Email::factory()->for($this->user)->create(['subject' => 'My own mail']);
        Email::factory()->create(['subject' => 'Somebody else mail']);

        $this->actingAs($this->user)->get('/')
            ->assertOk()
            ->assertSee('My own mail')
            ->assertDontSee('Somebody else mail');
    }

    public function test_tabs_filter_by_category_and_all_hides_spam(): void
    {
        Email::factory()->for($this->user)->create(['subject' => 'Weekly deals', 'category' => MailCategory::Promotions]);
        Email::factory()->for($this->user)->create(['subject' => 'You won a prize', 'category' => MailCategory::Spam]);
        Email::factory()->for($this->user)->create(['subject' => 'Lunch tomorrow', 'replied_at' => now()]);

        $this->actingAs($this->user)->get('/?tab=promotions')
            ->assertSee('Weekly deals')->assertDontSee('Lunch tomorrow');

        $this->actingAs($this->user)->get('/?tab=spam')->assertSee('You won a prize');
        $this->actingAs($this->user)->get('/')->assertDontSee('You won a prize')->assertSee('Lunch tomorrow');
        $this->actingAs($this->user)->get('/?tab=replied')->assertSee('Lunch tomorrow')->assertDontSee('Weekly deals');
    }

    public function test_newest_first_by_default_and_priority_toggle(): void
    {
        Email::factory()->for($this->user)->analysed(90)->create(['subject' => 'Older urgent', 'received_at' => now()->subDays(3)]);
        Email::factory()->for($this->user)->analysed(10)->create(['subject' => 'Newer newsletter', 'received_at' => now()->subDay()]);
        Email::factory()->for($this->user)->create(['subject' => 'Unscored newest', 'received_at' => now()]);

        $this->actingAs($this->user)->get('/')
            ->assertSeeInOrder(['Unscored newest', 'Newer newsletter', 'Older urgent']);

        $this->actingAs($this->user)->get('/?sort=priority')
            ->assertSeeInOrder(['Older urgent', 'Newer newsletter', 'Unscored newest']);
    }

    public function test_list_never_reads_mail_bodies(): void
    {
        Email::factory()->for($this->user)->withBody('secret body text')->count(3)->create();

        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $this->actingAs($this->user)->get('/')->assertOk()->assertDontSee('secret body text');

        $this->assertEmpty(array_filter($queries, fn ($sql) => str_contains($sql, 'email_bodies')));
    }

    public function test_detail_returns_body_for_owner(): void
    {
        $email = Email::factory()->for($this->user)->analysed(75, 'Pay the invoice.')
            ->withBody('Full plain body', '<p>Full html body</p>')->create();

        $this->actingAs($this->user)->getJson("/emails/{$email->id}")
            ->assertOk()
            ->assertJsonPath('data.body_text', 'Full plain body')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.summary', 'Pay the invoice.')
            ->assertJsonPath('data.html_url', route('emails.html', $email));
    }

    public function test_other_users_mail_is_not_found(): void
    {
        $foreign = Email::factory()->withBody('private', '<p>private</p>')->create();

        $this->actingAs($this->user)->getJson("/emails/{$foreign->id}")->assertNotFound();
        $this->actingAs($this->user)->get("/emails/{$foreign->id}/html")->assertNotFound();
    }

    public function test_html_is_served_with_a_sandbox_policy(): void
    {
        $email = Email::factory()->for($this->user)
            ->withBody('text', '<p>Hello</p><script>alert(1)</script><img src="https://tracker.example/pixel.gif">')
            ->create();

        $response = $this->actingAs($this->user)->get("/emails/{$email->id}/html");

        $response->assertOk();
        $policy = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('sandbox allow-popups', $policy);
        $this->assertStringNotContainsString('allow-scripts', $policy);
        $this->assertStringNotContainsString('allow-same-origin', $policy);
        $this->assertStringContainsString("default-src 'none'", $policy);
        $this->assertStringContainsString('img-src data: cid:;', $policy);
        $this->assertStringContainsString("style-src 'unsafe-inline';", $policy);
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        $withImages = $this->actingAs($this->user)->get("/emails/{$email->id}/html?images=1");
        $this->assertStringContainsString('img-src data: cid: https:', $withImages->headers->get('Content-Security-Policy'));
    }

    public function test_mail_without_html_has_no_html_view(): void
    {
        $email = Email::factory()->for($this->user)->withBody('Only text')->create();

        $this->actingAs($this->user)->getJson("/emails/{$email->id}")->assertJsonPath('data.html_url', null);
        $this->actingAs($this->user)->get("/emails/{$email->id}/html")->assertNotFound();
    }

    public function test_page_offers_gmail_connect_or_reconnect(): void
    {
        $fresh = User::factory()->create();
        $this->actingAs($fresh)->get('/')->assertSee('Connect Gmail');

        $this->actingAs($this->user)->get('/')->assertSee('class="reconnect-banner hidden"', false);

        $this->user->gmailAccount->update(['needs_reconnect' => true]);
        $this->actingAs($this->user)->get('/')
            ->assertSee('class="reconnect-banner"', false)
            ->assertSee('Reconnect Gmail');
    }

    public function test_invalid_tab_is_rejected(): void
    {
        $this->actingAs($this->user)->get('/?tab=drafts')->assertSessionHasErrors('tab');
    }
}
