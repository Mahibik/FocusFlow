<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use App\Services\FocusStatsService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Calendar page: monthly grid with the focus heatmap, weekly view and daily
 * agenda. All three share one "selected date" (?date=Y-m-d) and always
 * render the same daily detail from FocusStatsService, so the numbers match
 * the Dashboard and Analytics.
 */
class CalendarController extends Controller
{
    public function index(Request $request, FocusStatsService $stats): View
    {
        $user = $request->user();
        $tz = $user->timezone;

        $view = in_array($request->query('view'), ['month', 'week', 'day'], true) ? $request->query('view') : 'month';
        $date = $this->dateParam($request->query('date'), $tz);
        $today = CarbonImmutable::now($tz)->startOfDay();

        $data = match ($view) {
            'week' => $this->week($user, $stats, $date, $today),
            'day' => $this->day($user, $stats, $date, $today),
            default => $this->month($user, $stats, $date, $today),
        };

        return view('calendar.index', $data + [
            'view' => $view,
            'date' => $date->toDateString(),
            'todayKey' => $today->toDateString(),
            'detail' => $this->detail($user, $stats, $date),
            'tasks' => $this->linkableTasks($user),
            'tz' => $tz,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function month(User $user, FocusStatsService $stats, CarbonImmutable $date, CarbonImmutable $today): array
    {
        $monthStart = $date->startOfMonth();
        $gridStart = $monthStart->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $date->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY)->startOfDay();

        $focus = $stats->dailyFocus($user, $gridStart, $gridEnd);
        $schedules = $this->schedulesBetween($user, $gridStart, $gridEnd)
            ->groupBy(fn (Schedule $s) => $s->startLocal($user->timezone)->toDateString());
        $deadlines = $this->deadlinesBetween($user, $gridStart, $gridEnd)
            ->groupBy(fn (Task $t) => $t->deadline->toDateString());

        $weeks = [];
        $cells = [];
        $selected = $date->toDateString();
        $todayKey = $today->toDateString();

        for ($day = $gridStart; $day->lte($gridEnd); $day = $day->addDay()) {
            $key = $day->toDateString();
            $seconds = $focus[$key]['seconds'] ?? 0;

            $cells[] = [
                'date' => $key,
                'day' => $day->day,
                'in_month' => $day->month === $monthStart->month,
                'is_today' => $key === $todayKey,
                'is_selected' => $key === $selected,
                'seconds' => $seconds,
                'sessions' => $focus[$key]['sessions'] ?? 0,
                'level' => $stats->level($seconds),
                'schedule_count' => isset($schedules[$key]) ? $schedules[$key]->count() : 0,
                'deadline_count' => isset($deadlines[$key]) ? $deadlines[$key]->count() : 0,
            ];

            if (count($cells) === 7) {
                $weeks[] = $cells;
                $cells = [];
            }
        }

        // Monthly totals only include the days of the month itself.
        $prefix = $monthStart->format('Y-m');
        $monthSeconds = 0;
        foreach ($focus as $key => $day) {
            if (str_starts_with($key, $prefix)) {
                $monthSeconds += $day['seconds'];
            }
        }

        $daysElapsed = match (true) {
            $monthStart->isSameMonth($today) => $today->day,
            $monthStart->lt($today->startOfMonth()) => $monthStart->daysInMonth,
            default => 0,
        };

        return [
            'title' => $monthStart->format('F Y'),
            'prev' => $monthStart->subMonthNoOverflow()->toDateString(),
            'next' => $monthStart->addMonthNoOverflow()->toDateString(),
            'weeks' => $weeks,
            'monthSeconds' => $monthSeconds,
            'dailyAverage' => $daysElapsed > 0 ? intdiv($monthSeconds, $daysElapsed) : 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function week(User $user, FocusStatsService $stats, CarbonImmutable $date, CarbonImmutable $today): array
    {
        $start = $date->startOfWeek(CarbonInterface::MONDAY);
        $end = $start->addDays(6);

        $focus = $stats->dailyFocus($user, $start, $end);
        $schedules = $this->schedulesBetween($user, $start, $end)
            ->groupBy(fn (Schedule $s) => $s->startLocal($user->timezone)->toDateString());
        $deadlines = $this->deadlinesBetween($user, $start, $end)
            ->groupBy(fn (Task $t) => $t->deadline->toDateString());

        $days = [];
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $seconds = $focus[$key]['seconds'] ?? 0;

            $days[] = [
                'date' => $key,
                'label' => $day->format('D'),
                'day' => $day->day,
                'is_today' => $day->isSameDay($today),
                'is_selected' => $key === $date->toDateString(),
                'seconds' => $seconds,
                'level' => $stats->level($seconds),
                'schedules' => ($schedules[$key] ?? collect())->map(fn (Schedule $s) => $this->scheduleItem($s, $user->timezone))->all(),
                'deadlines' => ($deadlines[$key] ?? collect())->map(fn (Task $t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'completed' => $t->isCompleted(),
                ])->all(),
            ];
        }

        return [
            'title' => $start->format('j M').' - '.$end->format('j M Y'),
            'prev' => $date->subWeek()->toDateString(),
            'next' => $date->addWeek()->toDateString(),
            'days' => $days,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function day(User $user, FocusStatsService $stats, CarbonImmutable $date, CarbonImmutable $today): array
    {
        return [
            'title' => $date->format('l, j F Y'),
            'prev' => $date->subDay()->toDateString(),
            'next' => $date->addDay()->toDateString(),
        ];
    }

    /**
     * Daily detail panel: focus numbers, completed tasks, schedules, deadlines.
     *
     * @return array<string, mixed>
     */
    private function detail(User $user, FocusStatsService $stats, CarbonImmutable $date): array
    {
        $tz = $user->timezone;
        $summary = $stats->daySummary($user, $date);

        return [
            'label' => $date->format('l, j F Y'),
            'summary' => $summary,
            'level' => $stats->level($summary['focus_seconds']),
            'schedules' => $this->schedulesBetween($user, $date, $date)
                ->map(fn (Schedule $s) => $this->scheduleItem($s, $tz))
                ->all(),
            'deadlines' => $this->deadlinesBetween($user, $date, $date)
                ->map(fn (Task $t) => ['id' => $t->id, 'title' => $t->title, 'completed' => $t->isCompleted()])
                ->all(),
        ];
    }

    /**
     * Tasks offered in the schedule dialog: everything still open, plus any
     * task a schedule already points at, so editing a schedule linked to a
     * since-completed task does not silently drop the link.
     *
     * @return Collection<int, Task>
     */
    private function linkableTasks(User $user): Collection
    {
        $linkedIds = Schedule::query()
            ->where('user_id', $user->id)
            ->whereNotNull('task_id')
            ->select('task_id');

        return Task::query()
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->where('status', '!=', 'completed')->orWhereIn('id', $linkedIds))
            ->orderBy('title')
            ->get(['id', 'title']);
    }

    /**
     * @return Collection<int, Schedule>
     */
    private function schedulesBetween(User $user, CarbonInterface $fromLocal, CarbonInterface $toLocal): Collection
    {
        return Schedule::query()
            ->where('user_id', $user->id)
            ->whereBetween('start_at', [
                $fromLocal->copy()->startOfDay()->setTimezone('UTC'),
                $toLocal->copy()->endOfDay()->setTimezone('UTC'),
            ])
            ->with('task:id,title')
            ->orderBy('start_at')
            ->get();
    }

    /**
     * @return Collection<int, Task>
     */
    private function deadlinesBetween(User $user, CarbonInterface $fromLocal, CarbonInterface $toLocal): Collection
    {
        return Task::query()
            ->where('user_id', $user->id)
            ->whereBetween('deadline', [$fromLocal->toDateString(), $toLocal->toDateString()])
            ->orderBy('title')
            ->get(['id', 'title', 'status', 'deadline']);
    }

    /**
     * View model for one schedule, including the values the edit form needs.
     *
     * @return array<string, mixed>
     */
    private function scheduleItem(Schedule $schedule, string $tz): array
    {
        $start = $schedule->startLocal($tz);
        $end = $schedule->endLocal($tz);

        return [
            'id' => $schedule->id,
            'title' => $schedule->title,
            'description' => $schedule->description,
            'time' => $start->format('H:i').' - '.$end->format('H:i'),
            'task_id' => $schedule->task_id,
            'task_title' => $schedule->task?->title,
            'form' => [
                'title' => $schedule->title,
                'description' => $schedule->description,
                'start_at' => $start->format('Y-m-d\TH:i'),
                'end_at' => $end->format('Y-m-d\TH:i'),
                'task_id' => $schedule->task_id,
            ],
        ];
    }
}
