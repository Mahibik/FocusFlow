<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Task;
use App\Services\FocusStatsService;
use App\Services\GoalProgressService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, FocusStatsService $stats, GoalProgressService $goalProgress): View
    {
        $user = $request->user();
        $settings = $user->settings();

        $today = $user->localNow()->startOfDay();
        $todayStart = $today->setTimezone('UTC');
        $todayEnd = $today->endOfDay()->setTimezone('UTC');

        $summary = $stats->daySummary($user, $today);
        $goalSeconds = $settings->daily_focus_goal_minutes * 60;

        // Weekly Focus Tracker: one horizontal bar per day, Monday first.
        $weekStart = $today->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $focusByDay = $stats->dailyFocus($user, $weekStart, $weekEnd);
        $weekTotal = (int) array_sum(array_column($focusByDay, 'seconds'));
        $prevWeekTotal = $stats->totalSeconds($user, $weekStart->subWeek(), $weekEnd->subWeek());
        $weekTasks = (int) array_sum($stats->completedTasksByDay($user, $weekStart, $weekEnd));

        // Bars are scaled against the daily goal (or a busier day) so they stay comparable.
        $scale = max($goalSeconds, (int) max(array_column($focusByDay, 'seconds')), 1);
        $todayKey = $today->toDateString();

        $week = [];
        foreach ($focusByDay as $date => $day) {
            $week[] = [
                'date' => $date,
                'label' => CarbonImmutable::parse($date)->format('D'),
                'seconds' => $day['seconds'],
                'sessions' => $day['sessions'],
                'percent' => (int) min(100, round($day['seconds'] / $scale * 100)),
                'is_today' => $date === $todayKey,
                'is_future' => $date > $todayKey,
            ];
        }

        // Days of this week that have started (Mon = 1 ... Sun = 7), used for the daily average.
        $daysElapsed = max(1, $today->dayOfWeekIso);

        // Today's Tasks: open tasks that are in progress or due today/overdue,
        // plus whatever was completed today so it can be ticked off visibly.
        $todayTasks = Task::query()
            ->where('user_id', $user->id)
            ->with('category')
            ->where(function ($query) use ($todayKey, $todayStart, $todayEnd) {
                $query->where(function ($open) use ($todayKey) {
                    $open->where('status', '!=', 'completed')
                        ->where(function ($due) use ($todayKey) {
                            $due->where('status', 'in_progress')
                                ->orWhereDate('deadline', '<=', $todayKey);
                        });
                })->orWhere(function ($done) use ($todayStart, $todayEnd) {
                    $done->where('status', 'completed')
                        ->whereBetween('completed_at', [$todayStart, $todayEnd]);
                });
            })
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderByRaw("CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->orderBy('deadline')
            ->limit(8)
            ->get();

        $upcoming = Schedule::query()
            ->where('user_id', $user->id)
            ->where('end_at', '>=', now())
            ->orderBy('start_at')
            ->limit(5)
            ->get();

        $goals = $user->goals()
            ->where('status', 'active')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn ($goal) => ['goal' => $goal, 'progress' => $goalProgress->progress($goal, $user)]);

        return view('dashboard.index', [
            'user' => $user,
            'todayKey' => $todayKey,
            'summary' => $summary,
            'goalSeconds' => $goalSeconds,
            'goalPercent' => $goalSeconds > 0 ? (int) min(100, round($summary['focus_seconds'] / $goalSeconds * 100)) : 0,
            'week' => $week,
            'weekTotal' => $weekTotal,
            'weekAverage' => intdiv($weekTotal, $daysElapsed),
            'weekDelta' => $prevWeekTotal > 0 ? (int) round(($weekTotal - $prevWeekTotal) / $prevWeekTotal * 100) : null,
            'weekTasks' => $weekTasks,
            'todayTasks' => $todayTasks,
            'upcoming' => $upcoming,
            'goals' => $goals,
        ]);
    }
}
