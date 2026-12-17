@extends('layouts.app')

@section('title', 'Analytics')
@section('page', 'analytics')

@php
    use App\Support\Format;

    $palette = config('focusflow.chart_palette');
    $totalSeconds = max(1, $metrics['focus_seconds']);
    $empty = $metrics['sessions'] === 0;
    $periodNoun = ['daily' => 'day', 'weekly' => 'week', 'monthly' => 'month'][$period];
    // Built here because @json() splits its argument on commas and cannot take an inline array.
    $chartData = ['bar' => $chart['bar'], 'trend' => $chart['trend'], 'categories' => $chart['categories'], 'palette' => $palette];
@endphp

@section('content')
    <div class="ff-page-head">
        <div>
            <h1 class="ff-title">Analytics</h1>
            <p class="ff-subtitle">Only finished focus sessions count: breaks and stopped timers are left out.</p>
        </div>

        <div class="ff-seg" role="group" aria-label="Report period">
            @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'] as $key => $name)
                <a href="{{ route('analytics.index', ['period' => $key]) }}" @if ($period === $key) aria-current="true" @endif>{{ $name }}</a>
            @endforeach
        </div>
    </div>

    <div class="mb-4 flex items-center gap-2">
        <a href="{{ route('analytics.index', ['period' => $period, 'date' => $prev]) }}" class="ff-btn ff-btn--ghost ff-btn--icon" aria-label="Previous {{ $periodNoun }}"><x-icon name="chevron-left" :size="18" /></a>
        <h2 class="ff-h2 min-w-[11rem] px-1 text-center" aria-live="polite">{{ $label }}</h2>
        @if ($hasNext)
            <a href="{{ route('analytics.index', ['period' => $period, 'date' => $next]) }}" class="ff-btn ff-btn--ghost ff-btn--icon" aria-label="Next {{ $periodNoun }}"><x-icon name="chevron-right" :size="18" /></a>
        @else
            <span class="ff-btn ff-btn--ghost ff-btn--icon" aria-disabled="true" aria-label="No later {{ $periodNoun }}"><x-icon name="chevron-right" :size="18" /></span>
        @endif
        @unless ($isCurrent)
            <a href="{{ route('analytics.index', ['period' => $period]) }}" class="ff-btn ff-btn--ghost ff-btn--sm ml-1">Current {{ $periodNoun }}</a>
        @endunless
    </div>

    {{-- metrics --}}
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="ff-card ff-card--dark ff-on-dark col-span-2 lg:col-span-1">
            <dt class="ff-muted text-sm">Total focus time</dt>
            <dd class="ff-num mt-3 text-[clamp(2.4rem,4vw,3.2rem)] leading-none">{{ Format::duration($metrics['focus_seconds']) }}</dd>
        </div>

        <div class="ff-card">
            <dt class="ff-muted text-sm">Pomodoro sessions</dt>
            <dd class="ff-num mt-3 text-[clamp(2.4rem,4vw,3.2rem)] leading-none">{{ $metrics['sessions'] }}</dd>
        </div>

        <div class="ff-card">
            <dt class="ff-muted text-sm">Task completion</dt>
            <dd class="ff-num mt-3 text-[clamp(2.4rem,4vw,3.2rem)] leading-none">
                @if ($metrics['completion_rate'] === null)<span class="ff-muted">-</span>@else{{ $metrics['completion_rate'] }}<span class="text-[0.5em]">%</span>@endif
            </dd>
        </div>

        <div class="ff-card ff-card--lime col-span-2 lg:col-span-1">
            <dt class="text-sm">Compared with the previous {{ $periodNoun }}</dt>
            <dd class="ff-num mt-3 text-[clamp(2.4rem,4vw,3.2rem)] leading-none">
                @if ($metrics['delta_percent'] === null)
                    <span class="text-xl font-semibold">No earlier data</span>
                @else
                    {{ $metrics['delta_percent'] >= 0 ? '+' : '' }}{{ $metrics['delta_percent'] }}<span class="text-[0.5em]">%</span>
                @endif
            </dd>
            @if ($metrics['previous_seconds'] > 0)
                <p class="mt-2 text-sm">{{ Format::duration($metrics['previous_seconds']) }} before</p>
            @endif
        </div>
    </dl>

    {{-- charts: lime reads best on dark surfaces, so they live on dark cards --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-12">
        <section class="ff-card ff-card--dark ff-on-dark lg:col-span-7" aria-labelledby="bar-h">
            <h2 id="bar-h" class="ff-h2 mb-4">{{ $chart['bar']['title'] }}</h2>
            <div class="relative h-64">
                <canvas id="chart-bar" role="img" aria-label="{{ $chart['bar']['title'] }}">{{ $chart['bar']['title'] }}: {{ Format::duration($metrics['focus_seconds']) }} in total.</canvas>
                @if ($empty)
                    <p class="ff-muted pointer-events-none absolute inset-0 grid place-items-center text-center text-sm">No focus sessions in this {{ $periodNoun }}.</p>
                @endif
            </div>
        </section>

        <section class="ff-card ff-card--dark ff-on-dark lg:col-span-5" aria-labelledby="cat-h">
            <h2 id="cat-h" class="ff-h2 mb-4">Focus by category</h2>

            @if (empty($chart['categories']))
                <div class="grid justify-items-start gap-3 py-4">
                    <x-doodle name="orbit" :size="56" class="text-lime" />
                    <p class="ff-muted max-w-[30ch] text-sm">Link tasks to your focus sessions to see where the time goes.</p>
                </div>
            @else
                <div class="relative mx-auto h-44 w-44">
                    <canvas id="chart-doughnut" role="img" aria-label="Focus time by category"></canvas>
                </div>

                <ul class="mt-5 grid gap-2.5 text-sm">
                    @foreach ($chart['categories'] as $i => $category)
                        <li class="flex items-center gap-3">
                            <span class="ff-dot" style="background: {{ $palette[$i % count($palette)] }}"></span>
                            <span class="min-w-0 flex-1 truncate">{{ $category['label'] }}</span>
                            <span class="ff-muted tabular-nums">{{ Format::duration($category['seconds']) }}</span>
                            <span class="w-10 text-right font-semibold tabular-nums">{{ round($category['seconds'] / $totalSeconds * 100) }}%</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="ff-card ff-card--dark ff-on-dark lg:col-span-12" aria-labelledby="trend-h">
            <h2 id="trend-h" class="ff-h2 mb-4">Trend: {{ strtolower($chart['trend']['title']) }}</h2>
            <div class="relative h-60">
                <canvas id="chart-line" role="img" aria-label="Focus time trend, {{ strtolower($chart['trend']['title']) }}"></canvas>
            </div>
        </section>
    </div>

    <script type="application/json" id="analytics-data">@json($chartData)</script>
@endsection
