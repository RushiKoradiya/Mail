<?php

namespace Tests\Feature\Gmail;

use App\Models\Email;
use App\Models\GmailAccount;
use App\Models\User;
use App\Services\Gmail\GoogleOAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GmailConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_connect_redirects_to_google_with_offline_access_and_state(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/gmail/connect');

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('offline', $query['access_type']);
        $this->assertSame('consent', $query['prompt']);
        $this->assertSame(GoogleOAuthService::GMAIL_SCOPE, $query['scope']);
        $this->assertSame(session('google_oauth_state'), $query['state']);
    }

    public function test_callback_stores_encrypted_tokens(): void
    {
        $this->fakeGoogle(scope: GoogleOAuthService::GMAIL_SCOPE);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'expected-state'])
            ->get('/gmail/callback?state=expected-state&code=auth-code')
            ->assertRedirect(route('mailbox'))
            ->assertSessionHas('status');

        $account = $user->gmailAccount()->firstOrFail();
        $this->assertSame('owner@gmail.com', $account->google_email);
        $this->assertSame('refresh-token-value', $account->refresh_token);

        $rawRow = DB::table('gmail_accounts')->first();
        $this->assertStringNotContainsString('refresh-token-value', $rawRow->refresh_token);
        $this->assertStringNotContainsString('access-token-value', $rawRow->access_token);
    }

    public function test_connecting_a_different_google_account_clears_the_old_mail(): void
    {
        $this->fakeGoogle(scope: GoogleOAuthService::GMAIL_SCOPE);
        $user = User::factory()->create();
        GmailAccount::factory()->for($user)->create(['google_email' => 'old@gmail.com']);
        Email::factory()->for($user)->count(2)->create();

        $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'expected-state'])
            ->get('/gmail/callback?state=expected-state&code=auth-code');

        $this->assertSame('owner@gmail.com', $user->gmailAccount()->first()->google_email);
        $this->assertSame(0, $user->emails()->count());
    }

    public function test_reconnecting_the_same_account_keeps_mail_and_old_refresh_token(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'new-access', 'expires_in' => 3599, 'scope' => GoogleOAuthService::GMAIL_SCOPE]),
            'gmail.googleapis.com/gmail/v1/users/me/profile' => Http::response(['emailAddress' => 'owner@gmail.com']),
        ]);
        $user = User::factory()->create();
        GmailAccount::factory()->for($user)->create(['google_email' => 'owner@gmail.com', 'refresh_token' => 'kept-refresh', 'needs_reconnect' => true]);
        Email::factory()->for($user)->create();

        $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'expected-state'])
            ->get('/gmail/callback?state=expected-state&code=auth-code');

        $account = $user->gmailAccount()->first();
        $this->assertSame('kept-refresh', $account->refresh_token);
        $this->assertFalse($account->needs_reconnect);
        $this->assertSame(1, $user->emails()->count());
    }

    public function test_callback_rejects_a_wrong_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'expected-state'])
            ->get('/gmail/callback?state=forged&code=auth-code')
            ->assertRedirect(route('mailbox'))
            ->assertSessionHasErrors('gmail');

        $this->assertNull($user->gmailAccount);
    }

    public function test_callback_refuses_when_gmail_scope_was_unticked(): void
    {
        $this->fakeGoogle(scope: 'openid');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'expected-state'])
            ->get('/gmail/callback?state=expected-state&code=auth-code')
            ->assertSessionHasErrors('mailmind');

        $this->assertNull($user->gmailAccount);
    }

    public function test_user_who_denied_consent_is_sent_back(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'expected-state'])
            ->get('/gmail/callback?state=expected-state&error=access_denied')
            ->assertSessionHasErrors('gmail');
    }

    private function fakeGoogle(string $scope): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'access-token-value',
                'refresh_token' => 'refresh-token-value',
                'expires_in' => 3599,
                'scope' => $scope,
            ]),
            'gmail.googleapis.com/gmail/v1/users/me/profile' => Http::response(['emailAddress' => 'Owner@gmail.com']),
        ]);
    }
}
