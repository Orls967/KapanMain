<?php

return [
    'dp_percent' => 50,
    'payment_window_minutes' => (int) env('PAYMENT_WINDOW_MINUTES', 30),
    'max_duration_hours' => 4,
    'max_days_ahead' => 30,
];