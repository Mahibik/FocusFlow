<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One timer run (focus or break).
 *
 * The timer is a small state machine driven by timestamps, never by a
 * client-side counter:
 *
 *   running --pause--> paused --resume--> running
 *   running|paused --complete (validated)--> completed
 *   running|paused --reset/skip--> interrupted
 *
 * `focused_seconds` is the number of seconds the timer has actually been
 * running up to the last checkpoint (pause/resume). While running, the
 * current stretch is `now - last_resumed_at`. Paused time is accumulated in
 * `paused_seconds` and never counts as focus.
 */
class PomodoroSession extends Model
{
    public const TYPE_FOCUS = 'focus';

    public const TYPE_SHORT_BREAK = 'short_break';

    public const TYPE_LONG_BREAK = 'long_break';

    public const TYPES = [self::TYPE_FOCUS, self::TYPE_SHORT_BREAK, self::TYPE_LONG_BREAK];

    public const STATUS_RUNNING = 'running';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_INTERRUPTED = 'interrupted';

    protected $fillable = [
        'user_id',
        'task_id',
        'session_type',
        'status',
        'started_at',
        'ended_at',
        'duration_seconds',
        'focused_seconds',
        'paused_seconds',
        'paused_at',
        'last_resumed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'paused_at' => 'datetime',
            'last_resumed_at' => 'datetime',
            'duration_seconds' => 'integer',
            'focused_seconds' => 'integer',
            'paused_seconds' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Only completed focus sessions count towards focus time, the heatmap,
     * analytics and goals (PRD section 6, rules 4-7).
     */
    public function scopeCompletedFocus(Builder $query): Builder
    {
        return $query->where('session_type', self::TYPE_FOCUS)
            ->where('status', self::STATUS_COMPLETED);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_RUNNING, self::STATUS_PAUSED], true);
    }

    /**
     * Seconds the timer has been running as of $at (checkpoint + current stretch).
     */
    public function activeSeconds(?CarbonInterface $at = null): int
    {
        $total = $this->focused_seconds;

        if ($this->status === self::STATUS_RUNNING && $this->last_resumed_at) {
            $at ??= now();
            $total += max(0, $at->getTimestamp() - $this->last_resumed_at->getTimestamp());
        }

        return $total;
    }

    public function remainingSeconds(?CarbonInterface $at = null): int
    {
        return max(0, $this->duration_seconds - $this->activeSeconds($at));
    }

    /**
     * The moment a running session reaches its planned length.
     */
    public function expectedEndAt(): ?CarbonInterface
    {
        if ($this->status !== self::STATUS_RUNNING || ! $this->last_resumed_at) {
            return null;
        }

        return $this->last_resumed_at->copy()
            ->addSeconds(max(0, $this->duration_seconds - $this->focused_seconds));
    }
}
