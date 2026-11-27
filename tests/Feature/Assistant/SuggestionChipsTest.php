<?php

namespace Tests\Feature\Assistant;

use App\Enums\MailCategory;
use App\Models\Email;
use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeLlm;
use Tests\TestCase;

class SuggestionChipsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private FakeLlm $llm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        GmailAccount::factory()->for($this->user)->create();
        $this->llm = FakeLlm::install();

        Email::factory()->for($this->user)->count(6)->create(['sender_name' => 'Amazon', 'sender_email' => 'orders@amazon.example', 'received_at' => now()->subDays(20)]);
        Email::factory()->for($this->user)->analysed(88)->create(['subject' => 'Electricity bill due', 'received_at' => now()->subDay()]);
        Email::factory()->for($this->user)->create(['category' => MailCategory::Promotions, 'received_at' => now()->subDays(2)]);
    }

    public function test_chips_are_built_from_the_users_data(): void
    {
        $this->actingAs($this->user)->get('/')
            ->assertSee('Last 5 from Amazon')
            ->assertSee('Mails with bills')
            ->assertSee('Total mail count')
            ->assertSee('High priority mails')
            ->assertSee('Not replied')
            ->assertSee('Last 7 days');
    }

    public function test_chip_answers_come_from_the_database_without_ai(): void
    {
        $this->actingAs($this->user)->getJson('/assistant/chips/top-sender')
            ->assertOk()
            ->assertJson(['used_ai' => false])
            ->assertJsonCount(5, 'emails')
            ->assertJsonPath('emails.0.sender', 'Amazon');

        $this->actingAs($this->user)->getJson('/assistant/chips/bills')
            ->assertJsonCount(1, 'emails')
            ->assertJsonPath('emails.0.subject', 'Electricity bill due');

        $this->actingAs($this->user)->getJson('/assistant/chips/total')
            ->assertJsonPath('answer', 'You have 8 mails synced: 7 primary, 1 promotions.');

        $this->actingAs($this->user)->getJson('/assistant/chips/last-7-days')->assertJsonCount(2, 'emails');

        $this->assertSame([], $this->llm->requests);
    }

    public function test_chips_only_see_the_users_own_mail(): void
    {
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->getJson('/assistant/chips/total')
            ->assertJsonPath('answer', 'You have no mail synced yet.');
        $this->actingAs($stranger)->getJson('/assistant/chips/top-sender')->assertNotFound();
    }

    public function test_unknown_chip_is_not_found(): void
    {
        $this->actingAs($this->user)->getJson('/assistant/chips/everything')->assertNotFound();
    }
}
