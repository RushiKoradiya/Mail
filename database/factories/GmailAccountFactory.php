<?php

namespace Database\Factories;

use App\Models\GmailAccount;
use App\Models\User;
use App\Services\Gmail\GoogleOAuthService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GmailAccount>
 */
class GmailAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'google_email' => fake()->unique()->safeEmail(),
            'access_token' => 'ya29.'.Str::random(40),
            'refresh_token' => '1//'.Str::random(40),
            'token_expires_at' => now()->addHour(),
            'granted_scopes' => GoogleOAuthService::GMAIL_SCOPE,
            'needs_reconnect' => false,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['token_expires_at' => now()->subMinute()]);
    }
}
