<?php

return [
    'provider' => env('AI_PROVIDER', 'openai'),
    'api_key' => env('AI_API_KEY'),
    'model' => env('AI_MODEL'),
    'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
    'timeout' => (int) env('AI_TIMEOUT', 45),
    'resume_max_kb' => (int) env('AI_CV_MAX_KB', 10240),
    'consent_version' => env('AI_CONSENT_VERSION', '1'),
];
