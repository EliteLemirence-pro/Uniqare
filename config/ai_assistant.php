<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Provider Mode
    |--------------------------------------------------------------------------
    | 'auto'   — Uses Gemini if GEMINI_API_KEY + GEMINI_MODEL are set, else
    |            OpenAI if OPENAI_API_KEY + OPENAI_MODEL are set, else falls
    |            back cleanly to Uniqare's built-in Local Smart Assistant.
    | 'gemini' — Force Gemini API (falls back to local on error/missing config).
    | 'openai' — Force OpenAI API (falls back to local on error/missing config).
    | 'local'  — Always use offline rule-based assistant (zero API cost/key).
    */
    'provider' => env('AI_ASSISTANT_PROVIDER', 'auto'),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', ''), // Paste your active model ID from Google AI Studio
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('AI_ASSISTANT_TIMEOUT', 15),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY', ''),
        'model' => env('OPENAI_MODEL', ''), // Paste your active model ID from OpenAI API docs
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'timeout' => (int) env('AI_ASSISTANT_TIMEOUT', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Conversation & Display Settings
    |--------------------------------------------------------------------------
    | History is stored in the Laravel session so no extra DB migration is
    | required in uniqare_db.
    */
    'session_key' => 'uq_ai_chat_history',
    'max_history' => 16,
    'max_message_length' => 600,
    'timezone' => env('AI_ASSISTANT_TIMEZONE', 'Asia/Kuala_Lumpur'),

    'quick_prompts' => [
        'patient' => [
            'Check my latest vitals',
            'Next appointment?',
            'My Medical ID',
            'My wellness points',
        ],
        'admin' => [
            'Any escalations?',
            'Pharmacy stock summary',
            "Today's appointments",
            'Patient contact readiness',
        ],
    ],
];
