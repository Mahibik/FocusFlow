<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;

/**
 * Goal progress is always derived from tracked activity (PRD 4.8):
 *  - focus_minutes   => minutes from completed focus sessions in the period
 *  - tasks_completed => tasks completed in the period
 * There is no manually entered "current value".
 */
class GoalProgressService
{
    public function __construct(private readonly FocusStatsService $stats)
    {
    }

    /**
     * @return array{actual:int, target:int, percent:int, state:string}
     */
    public function progress(Goal $goal, User $user): array
    {
        $tz = $user->timezone;
        $from = Carbon::parse($goal->start_date->toDateString(), $tz)->startOfDay();
        $to = Carbon::parse($goal->end_date->toDateString(), $tz)->endOfDay();

        $actual = match ($goal->goal_type) {
            Goal::TYPE_FOCUS_MINUTES => intdiv(
                (int) $this->stats->sessions($user, $from, $to)->sum('focused_seconds'),
                60
            ),
            default => Task::query()
                ->where('user_id', $user->id)
                ->whereBetween('completed_at', [
                    $from->copy()->setTimezone('UTC'),
                    $to->copy()->setTimezone('UTC'),
                ])
                ->count(),
        };

        $percent = $goal->target_value > 0
            ? min(100, (int) round($actual / $goal->target_value * 100))
            : 0;

        $today = Carbon::now($tz)->startOfDay();

        $state = match (true) {
            $goal->status === 'archived' => 'archived',
            $percent >= 100 => 'achieved',
            $today->gt($to) => 'ended',
            $today->lt($from) => 'upcoming',
            default => 'active',
        };

        return [
            'actual' => $actual,
            'target' => $goal->target_value,
            'percent' => $percent,
            'state' => $state,
        ];
    }
}
