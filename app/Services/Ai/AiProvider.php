<?php

namespace App\Services\Ai;

use App\Exceptions\AiNotConfiguredException;

/**
 * The provider picked by AI_PROVIDER, with its endpoint and model filled in
 * from config/ai.php unless .env overrides them.
 */
final readonly class AiProvider
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $baseUrl,
        public string $model,
        public ?string $apiKey,
        public int $timeoutSeconds,
        public string $tokenLimitField,
        public array $options,
    ) {}

    public static function fromConfig(): self
    {
        $name = strtolower(trim((string) config('ai.provider')));
        $preset = config("ai.providers.{$name}");

        if (! is_array($preset)) {
            $supported = implode(', ', array_keys(config('ai.providers')));

            throw new AiNotConfiguredException("AI_PROVIDER \"{$name}\" is not supported. Use one of: {$supported}.");
        }

        return new self(
            name: $name,
            label: $preset['label'],
            baseUrl: rtrim((string) (config('ai.base_url') ?: $preset['base_url']), '/'),
            model: (string) (config('ai.model') ?: $preset['model']),
            apiKey: filled(config('ai.api_key')) ? (string) config('ai.api_key') : null,
            timeoutSeconds: max(1, (int) config('ai.timeout')),
            tokenLimitField: $preset['token_limit_field'] ?? 'max_tokens',
            options: $preset['options'] ?? [],
        );
    }

    public function isReady(): bool
    {
        return $this->apiKey !== null;
    }

    public function chatCompletionsUrl(): string
    {
        return $this->baseUrl.'/chat/completions';
    }
}
