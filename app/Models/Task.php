<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    public const PRIORITIES = ['low', 'medium', 'high'];

    public const STATUSES = ['pending', 'in_progress', 'completed'];

    public const STATUS_LABELS = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
    ];

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'priority',
        'status',
        'deadline',
        'estimated_pomodoros',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'completed_at' => 'datetime',
            'estimated_pomodoros' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Keep completed_at consistent with status in one place, so every code
        // path (controller, seeder, tests) dates completions the same way.
        static::saving(function (Task $task) {
            if ($task->isDirty('status')) {
                $task->completed_at = $task->status === 'completed'
                    ? ($task->completed_at ?? now())
                    : null;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function pomodoroSessions(): HasMany
    {
        return $this->hasMany(PomodoroSession::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Deadlines are plain dates; compare against the user's local "today".
     */
    public function isOverdue(string $today): bool
    {
        return ! $this->isCompleted()
            && $this->deadline !== null
            && $this->deadline->toDateString() < $today;
    }
}
