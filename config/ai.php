<?php

return [
    'provider' => env('AI_PROVIDER', 'openai'),
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'timeout' => (int) env('OPENAI_TIMEOUT', 45),
        'input_cost_per_million' => (float) env('OPENAI_INPUT_COST_PER_MILLION', 0.15),
        'output_cost_per_million' => (float) env('OPENAI_OUTPUT_COST_PER_MILLION', 0.60),
    ],
];
