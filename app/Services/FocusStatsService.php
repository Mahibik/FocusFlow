<?php

namespace App\Services;

use App\Models\PomodoroSession;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Single source of truth for focus statistics.
 *
 * Dashboard, Calendar/Heatmap, Goals and Analytics all read from here so the
 * numbers can never disagree (PRD 5.5 / 6.7). Rules applied everywhere:
 *
 *  - only completed focus sessions count (breaks and interrupted runs never do);
 *  - a session belongs to the user's *local* date on which it ended;
 *  - timestamps are stored in UTC and converted with the user's timezone.
 */
class FocusStatsService
{
    /**
     * Heatmap level 0-4 for a number of focus seconds (PRD 4.7).
     */
    public function level(int $seconds): int
    {
        if ($seconds <= 0) {
            return 0;
        }

        [$low, $moderate, $high] = config('focusflow.heatmap.thresholds');

        return match (true) {
            $seconds < $low => 1,
            $seconds <= $moderate => 2,
            $seconds <= $high => 3,
            default => 4,
        };
    }

    /**
     * Completed focus sessions that ended between two local dates (inclusive).
     *
     * @return Collection<int, PomodoroSession>
     */
    public function sessions(User $user, CarbonInterface $fromLocal, CarbonInterface $toLocal): Collection
    {
        return PomodoroSession::query()
            ->where('user_id', $user->id)
            ->completedFocus()
            ->whereBetween('ended_at', [
                $this->utc($fromLocal->copy()->startOfDay()),
                $this->utc($toLocal->copy()->endOfDay()),
            ])
            ->with(['task:id,title,category_id', 'task.category:id,name,color'])
            ->orderBy('ended_at')
            ->get();
    }

    /**
     * Focus seconds and session count per local date, zero-filled.
     *
     * @return array<string, array{seconds:int, sessions:int}>
     */
    public function dailyFocus(User $user, CarbonInterface $fromLocal, CarbonInterface $toLocal): array
    {
        $days = [];
        $end = $toLocal->copy()->endOfDay();

        // Re-assign on every step so this also works with immutable dates.
        for ($day = $fromLocal->copy()->startOfDay(); $day->lte($end); $day = $day->addDay()) {
            $days[$day->toDateString()] = ['seconds' => 0, 'sessions' => 0];
        }

        foreach ($this->sessions($user, $fromLocal, $toLocal) as $session) {
            $key = $this->localDate($session, $user->timezone);

            if (isset($days[$key])) {
                $days[$key]['seconds'] += $session->focused_seconds;
                $days[$key]['sessions']++;
            }
        }

        return $days;
    }

    /**
     * Number of tasks completed per local date.
     *
     * @return array<string, int>
     */
    public function completedTasksByDay(User $user, CarbonInterface $fromLocal, CarbonInterface $toLocal): array
    {
        $counts = [];

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereBetween('completed_at', [
                $this->utc($fromLocal->copy()->startOfDay()),
                $this->utc($toLocal->copy()->endOfDay()),
            ])
            ->get(['id', 'completed_at']);

        foreach ($tasks as $task) {
            $key = $task->completed_at->copy()->setTimezone($user->timezone)->toDateString();
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * Everything the Dashboard / Calendar detail panel shows for one local day.
     *
     * @return array{focus_seconds:int, sessions:int, avg_seconds:int, tasks_completed:int, completed_tasks:Collection, by_task:array<int, array{task_id:?int, title:string, seconds:int, sessions:int}>}
     */
    public function daySummary(User $user, CarbonInterface $localDay): array
    {
        $sessions = $this->sessions($user, $localDay, $localDay);
        $seconds = (int) $sessions->sum('focused_seconds');
        $count = $sessions->count();

        $byTask = $sessions
            ->groupBy(fn (PomodoroSession $s) => $s->task_id ?? 0)
            ->map(fn (Collection $group, $taskId) => [
                'task_id' => $taskId ?: null,
                'title' => $group->first()->task?->title ?? 'No task linked',
                'seconds' => (int) $group->sum('focused_seconds'),
                'sessions' => $group->count(),
            ])
            ->sortByDesc('seconds')
            ->values()
            ->all();

        $completedTasks = Task::query()
            ->where('user_id', $user->id)
            ->whereBetween('completed_at', [
                $this->utc($localDay->copy()->startOfDay()),
                $this->utc($localDay->copy()->endOfDay()),
            ])
            ->orderBy('completed_at')
            ->get(['id', 'title']);

        return [
            'focus_seconds' => $seconds,
            'sessions' => $count,
            'avg_seconds' => $count > 0 ? intdiv($seconds, $count) : 0,
            'tasks_completed' => $completedTasks->count(),
            'completed_tasks' => $completedTasks,
            'by_task' => $byTask,
        ];
    }

    /**
     * Focus seconds per local hour (0-23) for one day.
     *
     * @return array<int, int>
     */
    public function hourlyFocus(User $user, CarbonInterface $localDay): array
    {
        $hours = array_fill(0, 24, 0);

        foreach ($this->sessions($user, $localDay, $localDay) as $session) {
            $hour = $session->ended_at->copy()->setTimezone($user->timezone)->hour;
            $hours[$hour] += $session->focused_seconds;
        }

        return $hours;
    }

    /**
     * Focus seconds grouped by the category of the linked task.
     *
     * @return array<int, array{label:string, seconds:int, color:?string}>
     */
    public function categoryBreakdown(User $user, CarbonInterface $fromLocal, CarbonInterface $toLocal): array
    {
        return $this->sessions($user, $fromLocal, $toLocal)
            ->groupBy(fn (PomodoroSession $s) => $s->task?->category?->name ?? 'Uncategorized')
            ->map(fn (Collection $group, $label) => [
                'label' => (string) $label,
                'seconds' => (int) $group->sum('focused_seconds'),
                'color' => $group->first()->task?->category?->color,
            ])
            ->sortByDesc('seconds')
            ->values()
            ->all();
    }

    public function totalSeconds(User $user, CarbonInterface $fromLocal, CarbonInterface $toLocal): int
    {
        return (int) $this->sessions($user, $fromLocal, $toLocal)->sum('focused_seconds');
    }

    /**
     * Local calendar date (Y-m-d) a session is attributed to: the day it ended.
     */
    public function localDate(PomodoroSession $session, string $timezone): string
    {
        return $session->ended_at->copy()->setTimezone($timezone)->toDateString();
    }

    private function utc(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->setTimezone('UTC');
    }
}
