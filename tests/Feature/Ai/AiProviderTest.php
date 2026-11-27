<?php

namespace Tests\Feature\Ai;

use App\Exceptions\AiNotConfiguredException;
use App\Services\Ai\AiProvider;
use App\Services\Ai\LlmClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AiProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.base_url' => null, 'ai.model' => null, 'ai.api_key' => 'secret-key']);
    }

    #[DataProvider('providers')]
    public function test_each_provider_is_picked_by_name_alone(string $name, string $expectedUrl, string $expectedModel, string $tokenField): void
    {
        config(['ai.provider' => $name]);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => '{"ok": true}']]]])]);

        $answer = app(LlmClient::class)->json([['role' => 'user', 'content' => 'hi']], maxTokens: 123);

        $this->assertSame(['ok' => true], $answer);

        Http::assertSent(function (Request $request) use ($expectedUrl, $expectedModel, $tokenField) {
            return $request->url() === $expectedUrl
                && $request['model'] === $expectedModel
                && $request[$tokenField] === 123
                && $request->hasHeader('Authorization', 'Bearer secret-key')
                && ! isset($request['temperature']);
        });
    }

    public static function providers(): array
    {
        return [
            'groq' => ['groq', 'https://api.groq.com/openai/v1/chat/completions', 'openai/gpt-oss-120b', 'max_completion_tokens'],
            'gemini' => ['gemini', 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions', 'gemini-flash-latest', 'max_tokens'],
            'openai' => ['openai', 'https://api.openai.com/v1/chat/completions', 'gpt-5-mini', 'max_completion_tokens'],
            'grok' => ['grok', 'https://api.x.ai/v1/chat/completions', 'grok-4.7', 'max_tokens'],
            'openrouter' => ['openrouter', 'https://openrouter.ai/api/v1/chat/completions', 'openai/gpt-oss-120b', 'max_tokens'],
        ];
    }

    public function test_model_and_base_url_can_be_overridden(): void
    {
        config(['ai.provider' => 'GROQ', 'ai.model' => 'some-new-model', 'ai.base_url' => 'https://proxy.example.com/v1/']);

        $provider = AiProvider::fromConfig();

        $this->assertSame('groq', $provider->name);
        $this->assertSame('some-new-model', $provider->model);
        $this->assertSame('https://proxy.example.com/v1/chat/completions', $provider->chatCompletionsUrl());
    }

    public function test_unknown_provider_is_reported_clearly_and_ai_is_skipped(): void
    {
        config(['ai.provider' => 'claudeish']);

        $this->assertFalse(app(LlmClient::class)->isConfigured());

        $this->expectException(AiNotConfiguredException::class);
        $this->expectExceptionMessage('AI_PROVIDER "claudeish" is not supported. Use one of: groq, gemini, openai, grok, openrouter.');

        AiProvider::fromConfig();
    }

    public function test_missing_key_means_not_configured(): void
    {
        config(['ai.provider' => 'gemini', 'ai.api_key' => '']);

        $this->assertFalse(app(LlmClient::class)->isConfigured());
    }
}
