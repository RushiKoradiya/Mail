<?php

namespace Tests\Support;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Fakes the OpenAI compatible endpoint at https://llm.test/v1 (see phpunit.xml).
 * Queued answers are used in order, then the default answer repeats.
 */
class FakeLlm
{
    /** @var array<int, array{status: int, body: array<string, mixed>}> */
    private array $queue = [];

    /** @var array<int, array<string, mixed>> */
    public array $requests = [];

    public array $defaultAnswer = ['summary' => 'A short summary.', 'priority_score' => 50];

    public static function install(): self
    {
        $fake = new self;

        Http::fake(function (Request $request) use ($fake) {
            if (parse_url($request->url(), PHP_URL_HOST) !== 'llm.test') {
                return null;
            }

            return $fake->handle($request);
        });

        return $fake;
    }

    public function answer(array $json): self
    {
        return $this->answerWithText(json_encode($json));
    }

    public function answerWithText(string $content): self
    {
        $this->queue[] = ['status' => 200, 'body' => self::completion($content)];

        return $this;
    }

    public function rateLimit(): self
    {
        $this->queue[] = ['status' => 429, 'body' => ['error' => ['message' => 'Rate limit reached']]];

        return $this;
    }

    public function serverError(): self
    {
        $this->queue[] = ['status' => 503, 'body' => ['error' => ['message' => 'Overloaded']]];

        return $this;
    }

    public function lastUserPrompt(): string
    {
        $messages = end($this->requests)['messages'] ?? [];

        return (string) (collect($messages)->where('role', 'user')->last()['content'] ?? '');
    }

    private function handle(Request $request)
    {
        $this->requests[] = $request->data();

        $next = array_shift($this->queue) ?? ['status' => 200, 'body' => self::completion(json_encode($this->defaultAnswer))];

        return Http::response($next['body'], $next['status']);
    }

    private static function completion(string $content): array
    {
        return ['choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $content]]]];
    }
}
