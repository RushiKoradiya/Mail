<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationAndApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_lands_on_pending_page(): void
    {
        $this->post('/register', [
            'name' => 'Priya Shah',
            'email' => 'priya@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect(route('mailbox'));

        $user = User::where('email', 'priya@example.com')->firstOrFail();
        $this->assertFalse($user->isApproved());
        $this->assertFalse($user->is_admin);

        $this->get('/')->assertRedirect(route('pending'));
        $this->get('/pending')->assertOk()->assertSee('Pending approval');
    }

    public function test_admin_email_from_env_is_approved_on_sign_up(): void
    {
        $this->post('/register', [
            'name' => 'Admin',
            'email' => 'Admin@MailMind.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $admin = User::where('email', 'admin@mailmind.test')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue($admin->isApproved());

        $this->get('/')->assertOk();
    }

    public function test_admin_list_is_applied_again_on_login(): void
    {
        User::factory()->pending()->create(['email' => 'admin@mailmind.test']);

        $this->post('/login', ['email' => 'admin@mailmind.test', 'password' => 'password'])
            ->assertRedirect(route('mailbox'));

        $this->assertTrue(User::where('email', 'admin@mailmind.test')->first()->is_admin);
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => '',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'someone@example.com']);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'someone@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'someone@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pending_user_gets_json_403_on_api_calls(): void
    {
        $user = User::factory()->pending()->create();

        $this->actingAs($user)
            ->getJson('/')
            ->assertForbidden()
            ->assertJson(['error' => 'pending_approval']);
    }
}
