<?php

return [
    'enabled' => env('SESSION_SECURITY_ENABLED', true),
    'staff_idle_minutes' => (int) env('SESSION_STAFF_IDLE_MINUTES', 30),
    'student_idle_minutes' => (int) env('SESSION_STUDENT_IDLE_MINUTES', 120),
    'staff_max_minutes' => (int) env('SESSION_STAFF_MAX_MINUTES', 480),
    'warning_seconds' => (int) env('SESSION_WARNING_SECONDS', 120),
];
