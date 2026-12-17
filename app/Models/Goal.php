<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Goal extends Model
{
    public const TYPE_FOCUS_MINUTES = 'focus_minutes';

    public const TYPE_TASKS_COMPLETED = 'tasks_completed';

    public const TYPES = [
        self::TYPE_FOCUS_MINUTES => 'Focus Time',
        self::TYPE_TASKS_COMPLETED => 'Completed Tasks',
    ];

    public const STATUSES = ['active', 'archived'];

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'goal_type',
        'target_value',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'target_value' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->goal_type] ?? $this->goal_type;
    }
}
