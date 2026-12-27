<?php

declare(strict_types=1);

return [
    /*
    | OpenAI-compatible chat completions endpoint. Works with OpenAI,
    | OpenRouter, Gemini's OpenAI-compatible endpoint, etc.
    */
    'api_key' => env('AI_API_KEY'),
    'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
    'model' => env('AI_MODEL', 'gpt-4o-mini'),
    'timeout' => (int) env('AI_TIMEOUT', 90),
];
