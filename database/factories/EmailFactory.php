<?php

namespace Database\Factories;

use App\Enums\AnalysisStatus;
use App\Enums\MailCategory;
use App\Models\Email;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Email>
 */
class EmailFactory extends Factory
{
    public function definition(): array
    {
        $messageId = Str::lower(Str::random(16));

        return [
            'user_id' => User::factory(),
            'gmail_message_id' => $messageId,
            'gmail_thread_id' => $messageId,
            'message_id_header' => '<'.Str::uuid().'@mail.example.com>',
            'sender_name' => fake()->name(),
            'sender_email' => fake()->safeEmail(),
            'subject' => fake()->sentence(6),
            'snippet' => fake()->sentence(14),
            'category' => MailCategory::Primary,
            'label_ids' => ['INBOX', 'CATEGORY_PERSONAL'],
            'received_at' => fake()->dateTimeBetween('-2 months'),
            'analysis_status' => AnalysisStatus::Pending,
        ];
    }

    public function analysed(int $score, ?string $summary = null): static
    {
        return $this->state(fn () => [
            'priority_score' => $score,
            'summary' => $summary ?? fake()->sentence(10),
            'analysis_status' => AnalysisStatus::Analysed,
            'analysed_at' => now(),
        ]);
    }

    public function withBody(?string $text = 'Hello there', ?string $html = null): static
    {
        return $this->afterCreating(fn (Email $email) => $email->body()->create([
            'body_text' => $text,
            'body_html' => $html,
        ]));
    }
}
