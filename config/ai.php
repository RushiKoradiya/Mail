<?php

/*
| Every provider below speaks the OpenAI style chat completions API, so
| switching is two lines in .env: AI_PROVIDER and AI_API_KEY. AI_MODEL and
| AI_BASE_URL are optional overrides for when a provider renames a model.
|
| token_limit_field: newer OpenAI models reject max_tokens and want
| max_completion_tokens. options are sent as extra request fields.
*/

return [

    'provider' => env('AI_PROVIDER', 'groq'),

    'api_key' => env('AI_API_KEY'),

    'model' => env('AI_MODEL'),

    'base_url' => env('AI_BASE_URL'),

    'timeout' => (int) env('AI_TIMEOUT', 20),

    'providers' => [

        'groq' => [
            'label' => 'Groq',
            'base_url' => 'https://api.groq.com/openai/v1',
            'model' => 'openai/gpt-oss-120b',
            'token_limit_field' => 'max_completion_tokens',
            'options' => ['reasoning_effort' => 'low'],
        ],

        'gemini' => [
            'label' => 'Google Gemini',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'model' => 'gemini-flash-latest',
            'token_limit_field' => 'max_tokens',
            'options' => ['reasoning_effort' => 'low'],
        ],

        'openai' => [
            'label' => 'OpenAI',
            'base_url' => 'https://api.openai.com/v1',
            'model' => 'gpt-5-mini',
            'token_limit_field' => 'max_completion_tokens',
            'options' => ['reasoning_effort' => 'minimal'],
        ],

        'grok' => [
            'label' => 'xAI Grok',
            'base_url' => 'https://api.x.ai/v1',
            'model' => 'grok-4.7',
            'token_limit_field' => 'max_tokens',
            'options' => [],
        ],

        'openrouter' => [
            'label' => 'OpenRouter',
            'base_url' => 'https://openrouter.ai/api/v1',
            'model' => 'openai/gpt-oss-120b',
            'token_limit_field' => 'max_tokens',
            'options' => [],
        ],

    ],

];
