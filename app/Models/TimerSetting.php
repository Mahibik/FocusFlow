<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimerSetting extends Model
{
    protected $fillable = [
        'user_id',
        'focus_duration',
        'short_break_duration',
        'long_break_duration',
        'long_break_interval',
        'auto_start_break',
        'auto_start_focus',
        'sound_enabled',
        'daily_focus_goal_minutes',
    ];

    protected function casts(): array
    {
        return [
            'focus_duration' => 'integer',
            'short_break_duration' => 'integer',
            'long_break_duration' => 'integer',
            'long_break_interval' => 'integer',
            'daily_focus_goal_minutes' => 'integer',
            'auto_start_break' => 'boolean',
            'auto_start_focus' => 'boolean',
            'sound_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Planned length in seconds for a given session type.
     */
    public function durationSeconds(string $sessionType): int
    {
        $minutes = match ($sessionType) {
            PomodoroSession::TYPE_SHORT_BREAK => $this->short_break_duration,
            PomodoroSession::TYPE_LONG_BREAK => $this->long_break_duration,
            default => $this->focus_duration,
        };

        return $minutes * 60;
    }
}
