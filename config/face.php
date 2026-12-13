<?php

return [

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

];
