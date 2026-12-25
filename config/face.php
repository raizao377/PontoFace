<?php

return [

    'service_url' => env('FACE_SERVICE_URL'),

    'service_token' => env('FACE_SERVICE_TOKEN'),

    'connect_timeout_seconds' => (int) env('FACE_SERVICE_CONNECT_TIMEOUT', 1),

    'timeout_seconds' => (int) env('FACE_SERVICE_TIMEOUT', 3),

    'enrollment_timeout_seconds' => (int) env('FACE_ENROLLMENT_TIMEOUT', 30),

    'template_active_key_version' => (int) env('FACE_TEMPLATE_ACTIVE_KEY_VERSION', 1),

    'template_keys' => json_decode((string) env('FACE_TEMPLATE_KEYS', '{}'), true) ?: [],

    /*
    |--------------------------------------------------------------------------
    | Face verification attempt limiting
    |--------------------------------------------------------------------------
    |
    | Temporary block applied per collaborator and per device after repeated
    | face verification failures. Counters live in the cache with a short
    | window; the block expires on its own.
    |
    */

    'max_attempts' => (int) env('FACE_MAX_ATTEMPTS', 3),

    'failure_window_minutes' => (int) env('FACE_FAILURE_WINDOW_MINUTES', 15),

    'block_minutes' => (int) env('FACE_BLOCK_MINUTES', 15),

    'challenge_ttl_seconds' => (int) env('FACE_CHALLENGE_TTL_SECONDS', 90),

];
