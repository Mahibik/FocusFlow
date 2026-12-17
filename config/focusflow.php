<?php

/*
|--------------------------------------------------------------------------
| FocusFlow application settings
|--------------------------------------------------------------------------
| Central place for product constants taken from the PRD so that services,
| validation rules and views never hard-code them.
*/

return [

    // Timezone given to a new account when the browser does not report one.
    'default_timezone' => env('FOCUSFLOW_DEFAULT_TIMEZONE', 'Asia/Jakarta'),

    'timer' => [

        // PRD 4.10 default settings (+ daily focus goal, PRD 4.4 / 4.2).
        'defaults' => [
            'focus_duration' => 25,
            'short_break_duration' => 5,
            'long_break_duration' => 15,
            'long_break_interval' => 4,
            'auto_start_break' => false,
            'auto_start_focus' => false,
            'sound_enabled' => true,
            'daily_focus_goal_minutes' => 120,
        ],

        // [min, max] in minutes (interval in sessions).
        'limits' => [
            'focus' => [1, 180],
            'short_break' => [1, 60],
            'long_break' => [1, 120],
            'interval' => [2, 12],
            'daily_goal' => [10, 720],
        ],

        // A client may report completion up to this many seconds early to
        // absorb clock rounding. Anything earlier is rejected by the backend.
        'completion_tolerance_seconds' => 1,
    ],

    // PRD 4.7 heatmap boundaries in seconds:
    // < 1h = Low, 1-2h = Moderate, 2-4h = High, > 4h = Very high.
    'heatmap' => [
        'thresholds' => [3600, 7200, 14400],
    ],

    // Brand-compatible swatches offered for task categories.
    'category_colors' => ['#C6FF35', '#171717', '#397A36', '#8A8A83', '#D9D9D4'],

    // Series colours for the Analytics doughnut. They sit on a dark card, so
    // every value keeps strong contrast against Asphalt Black.
    'chart_palette' => ['#C6FF35', '#F5F5F2', '#6FBD6A', '#8A8A83', '#D9D9D4', '#397A36', '#B4EE1C', '#5C5C57'],

];
