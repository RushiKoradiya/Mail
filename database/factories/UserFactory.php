<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_admin' => false,
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['approved_at' => null]);
    }

    /**
     * Admins must also be listed in ADMIN_EMAILS, phpunit.xml lists admin@mailmind.test.
     */
    public function admin(string $email = 'admin@mailmind.test'): static
    {
        return $this->state(fn () => ['email' => $email, 'is_admin' => true, 'approved_at' => now()]);
    }
}
