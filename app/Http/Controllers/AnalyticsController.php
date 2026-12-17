<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use App\Services\FocusStatsService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Productivity reports for a daily, weekly or monthly period (PRD 4.9).
 * Chart data is prepared here as plain arrays and rendered with Chart.js.
 */
class AnalyticsController extends Controller
{
    public function index(Request $request, FocusStatsService $stats): View
    {
        $user = $request->user();
        $tz = $user->timezone;

        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly'], true)
            ? $request->query('period')
            : 'weekly';

        $anchor = $this->dateParam($request->query('date'), $tz);
        $today = CarbonImmutable::now($tz)->startOfDay();

        [$from, $to, $prevFrom, $prevTo, $label, $prevAnchor, $nextAnchor] = match ($period) {
            'daily' => [
                $anchor, $anchor,
                $anchor->subDay(), $anchor->subDay(),
                $anchor->format('l, j F Y'),
                $anchor->subDay(), $anchor->addDay(),
            ],
            'monthly' => [
                $anchor->startOfMonth(), $anchor->endOfMonth()->startOfDay(),
                $anchor->startOfMonth()->subMonthNoOverflow(), $anchor->startOfMonth()->subMonthNoOverflow()->endOfMonth()->startOfDay(),
                $anchor->format('F Y'),
                $anchor->startOfMonth()->subMonthNoOverflow(), $anchor->startOfMonth()->addMonthNoOverflow(),
            ],
            default => [
                $anchor->startOfWeek(CarbonInterface::MONDAY), $anchor->startOfWeek(CarbonInterface::MONDAY)->addDays(6),
                $anchor->startOfWeek(CarbonInterface::MONDAY)->subWeek(), $anchor->startOfWeek(CarbonInterface::MONDAY)->subWeek()->addDays(6),
                $anchor->startOfWeek(CarbonInterface::MONDAY)->format('j M').' - '.$anchor->startOfWeek(CarbonInterface::MONDAY)->addDays(6)->format('j M Y'),
                $anchor->subWeek(), $anchor->addWeek(),
            ],
        };

        $sessions = $stats->sessions($user, $from, $to);
        $totalSeconds = (int) $sessions->sum('focused_seconds');
        $prevTotal = $stats->totalSeconds($user, $prevFrom, $prevTo);

        return view('analytics.index', [
            'period' => $period,
            'label' => $label,
            'prev' => $prevAnchor->toDateString(),
            'next' => $nextAnchor->toDateString(),
            'hasNext' => $nextAnchor->lte($today),
            'isCurrent' => $from->lte($today) && $to->gte($today),
            'metrics' => [
                'focus_seconds' => $totalSeconds,
                'sessions' => $sessions->count(),
                'completion_rate' => $this->completionRate($user, $from, $to),
                'previous_seconds' => $prevTotal,
                'delta_percent' => $prevTotal > 0 ? (int) round(($totalSeconds - $prevTotal) / $prevTotal * 100) : null,
            ],
            'chart' => [
                'bar' => $this->barSeries($user, $stats, $period, $from, $to, $anchor),
                'trend' => $this->trendSeries($user, $stats, $period, $anchor),
                'categories' => $stats->categoryBreakdown($user, $from, $to),
            ],
        ]);
    }

    /**
     * Focus minutes inside the selected period: per hour for a day, per day
     * for a week or month.
     *
     * @return array{title:string, labels:array<int,string>, values:array<int,int>}
     */
    private function barSeries(User $user, FocusStatsService $stats, string $period, CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $anchor): array
    {
        if ($period === 'daily') {
            $hours = $stats->hourlyFocus($user, $anchor);

            return [
                'title' => 'Focus minutes by hour',
                'labels' => array_map(fn (int $h) => sprintf('%02d', $h), array_keys($hours)),
                'values' => array_map(fn (int $s) => (int) round($s / 60), array_values($hours)),
            ];
        }

        $daily = $stats->dailyFocus($user, $from, $to);
        $labels = [];
        $values = [];

        foreach ($daily as $date => $day) {
            $d = CarbonImmutable::parse($date);
            $labels[] = $period === 'weekly' ? $d->format('D j') : (string) $d->day;
            $values[] = (int) round($day['seconds'] / 60);
        }

        return [
            'title' => 'Focus minutes per day',
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * Longer-range trend: last 7 days, 8 weeks or 6 months ending at the
     * selected period.
     *
     * @return array{title:string, labels:array<int,string>, values:array<int,int>}
     */
    private function trendSeries(User $user, FocusStatsService $stats, string $period, CarbonImmutable $anchor): array
    {
        $buckets = [];

        if ($period === 'daily') {
            for ($i = 6; $i >= 0; $i--) {
                $day = $anchor->subDays($i);
                $buckets[] = [$day->format('D j'), $day, $day];
            }
            $title = 'Last 7 days';
        } elseif ($period === 'weekly') {
            $weekStart = $anchor->startOfWeek(CarbonInterface::MONDAY);
            for ($i = 7; $i >= 0; $i--) {
                $start = $weekStart->subWeeks($i);
                $buckets[] = [$start->format('j M'), $start, $start->addDays(6)];
            }
            $title = 'Last 8 weeks';
        } else {
            $monthStart = $anchor->startOfMonth();
            for ($i = 5; $i >= 0; $i--) {
                $start = $monthStart->subMonthsNoOverflow($i);
                $buckets[] = [$start->format('M Y'), $start, $start->endOfMonth()->startOfDay()];
            }
            $title = 'Last 6 months';
        }

        $daily = $stats->dailyFocus($user, $buckets[0][1], end($buckets)[2]);
        $labels = [];
        $values = [];

        foreach ($buckets as [$bucketLabel, $start, $end]) {
            $seconds = 0;
            for ($day = $start; $day->lte($end); $day = $day->addDay()) {
                $seconds += $daily[$day->toDateString()]['seconds'] ?? 0;
            }
            $labels[] = $bucketLabel;
            $values[] = (int) round($seconds / 60);
        }

        return ['title' => $title, 'labels' => $labels, 'values' => $values];
    }

    /**
     * Completed tasks / (tasks completed in the period + still-open tasks that
     * were created or due in the period). Returns null when there is nothing
     * to measure.
     */
    private function completionRate(User $user, CarbonImmutable $from, CarbonImmutable $to): ?int
    {
        $utcFrom = $from->startOfDay()->setTimezone('UTC');
        $utcTo = $to->endOfDay()->setTimezone('UTC');

        $completed = Task::query()
            ->where('user_id', $user->id)
            ->whereBetween('completed_at', [$utcFrom, $utcTo])
            ->count();

        $open = Task::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->where(function ($q) use ($utcFrom, $utcTo, $from, $to) {
                $q->whereBetween('created_at', [$utcFrom, $utcTo])
                    ->orWhereBetween('deadline', [$from->toDateString(), $to->toDateString()]);
            })
            ->count();

        $total = $completed + $open;

        return $total > 0 ? (int) round($completed / $total * 100) : null;
    }
}
