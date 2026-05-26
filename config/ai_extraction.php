<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenAI Settings
    |--------------------------------------------------------------------------
    */

    'api_key' => env('OPENAI_API_KEY'),

    'model' => env('OPENAI_MODEL', 'gpt-4.1-mini'),

    'temperature' => (float) env('OPENAI_TEMPERATURE', 0),

    /*
    |--------------------------------------------------------------------------
    | Source Files
    |--------------------------------------------------------------------------
    |
    | Absolute paths to the prompt template, JSON schema, and example output.
    | Defaults match the existing `storage/app/public/seguros/` location.
    |
    */

    'paths' => [
        'prompt'  => storage_path('app/public/seguros/prompt.txt'),
        'schema'  => storage_path('app/public/seguros/schema.json'),
        'example' => storage_path('app/public/seguros/output.json'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Review Threshold
    |--------------------------------------------------------------------------
    |
    | Extractions with confidence below this value are routed to
    | extraction_status = 'needs_review' instead of 'done'.
    |
    */

    'review_threshold' => (float) env('AI_REVIEW_THRESHOLD', 0.7),

];
