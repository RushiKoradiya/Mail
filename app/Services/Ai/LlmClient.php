<?php

namespace App\Services\Ai;

use App\Exceptions\AiNotConfiguredException;
use App\Exceptions\AiRateLimitedException;
use App\Exceptions\AiRequestException;
use App\Exceptions\InvalidAiResponseException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to whichever OpenAI compatible provider AI_PROVIDER names (see config/ai.php).
 */
class LlmClient
{
    public function isConfigured(): bool
    {
        try {
            return AiProvider::fromConfig()->isReady();
        } catch (AiNotConfiguredException) {
            return false;
        }
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array<string, mixed>
     */
    public function json(array $messages, int $maxTokens = 300): array
    {
        $provider = AiProvider::fromConfig();

        if (! $provider->isReady()) {
            throw new AiNotConfiguredException;
        }

        $payload = [
            'model' => $provider->model,
            'messages' => $messages,
            $provider->tokenLimitField => $maxTokens,
            'response_format' => ['type' => 'json_object'],
        ] + $provider->options;

        try {
            $response = Http::withToken($provider->apiKey)
                ->acceptJson()
                ->timeout($provider->timeoutSeconds)
                ->post($provider->chatCompletionsUrl(), $payload);
        } catch (ConnectionException) {
            throw new AiRequestException;
        }

        if ($response->status() === 429) {
            throw new AiRateLimitedException;
        }

        // Groq answers 400 json_validate_failed when the model broke JSON mode.
        if ($response->status() === 400 && $response->json('error.code') === 'json_validate_failed') {
            throw new InvalidAiResponseException;
        }

        if ($response->failed()) {
            Log::warning('LLM request failed', ['provider' => $provider->name, 'status' => $response->status()]);

            throw new AiRequestException;
        }

        $decoded = json_decode($this->withoutCodeFence((string) $response->json('choices.0.message.content')), true);

        if (! is_array($decoded)) {
            throw new InvalidAiResponseException;
        }

        return $decoded;
    }

    private function withoutCodeFence(string $content): string
    {
        $content = trim($content);

        if (str_starts_with($content, '```')) {
            $content = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $content);
        }

        return $content;
    }
}
