<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_pending_users_and_can_approve(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create(['email' => 'waiting@example.com']);

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('waiting@example.com');

        $this->actingAs($admin)
            ->patch("/admin/users/{$pending->id}/approve")
            ->assertRedirect();

        $pending->refresh();
        $this->assertTrue($pending->isApproved());
        $this->assertSame($admin->id, $pending->approved_by);
    }

    public function test_admin_can_revoke_a_user(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($admin)->patch("/admin/users/{$member->id}/revoke")->assertRedirect();

        $this->assertFalse($member->refresh()->isApproved());
        $this->actingAs($member)->get('/')->assertRedirect(route('pending'));
    }

    public function test_admin_cannot_revoke_themselves_or_env_admins(): void
    {
        config(['mailmind.admin_emails' => ['admin@mailmind.test', 'second@mailmind.test']]);
        $admin = User::factory()->admin()->create();
        $envAdmin = User::factory()->admin('second@mailmind.test')->create();

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/revoke")->assertSessionHasErrors('user');
        $this->actingAs($admin)->patch("/admin/users/{$envAdmin->id}/revoke")->assertSessionHasErrors('user');

        $this->assertTrue($admin->refresh()->isApproved());
        $this->assertTrue($envAdmin->refresh()->isApproved());
    }

    public function test_removing_an_email_from_admin_emails_takes_admin_rights_away(): void
    {
        $admin = User::factory()->admin()->create();
        config(['mailmind.admin_emails' => []]);

        $this->actingAs($admin)->get('/admin/users')->assertForbidden();

        auth()->logout();
        $this->post('/login', ['email' => 'admin@mailmind.test', 'password' => 'password']);

        $this->assertFalse($admin->fresh()->is_admin);
        $this->assertTrue($admin->fresh()->isApproved());
    }

    public function test_regular_user_cannot_open_admin_pages(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->pending()->create();

        $this->actingAs($member)->get('/admin/users')->assertForbidden();
        $this->actingAs($member)->patch("/admin/users/{$other->id}/approve")->assertForbidden();

        $this->assertFalse($other->refresh()->isApproved());
    }
}
