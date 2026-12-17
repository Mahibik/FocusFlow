@extends('layouts.app')

@section('title', 'Dashboard')
@section('page', 'dashboard')

@php
    use App\Support\Format;

    $local = $user->localNow();
    $hour = $local->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $firstName = \Illuminate\Support\Str::of($user->name)->before(' ');
    $openToday = $todayTasks->where('status', '!=', 'completed')->count();
@endphp

@section('content')
    <div class="ff-page-head relative">
        <div>
            <h1 class="ff-title">{{ $greeting }}, {{ $firstName }}</h1>
            <p class="ff-subtitle">{{ $local->format('l, j F Y') }}</p>
        </div>

        <a href="{{ route('pomodoro.index') }}" class="ff-btn ff-btn--lime ff-btn--lg">
            <x-icon name="play" :size="18" />
            Start focus
        </a>

        <x-doodle name="star" :size="34" class="absolute -top-3 right-[34%] hidden text-asphalt md:block" />
    </div>

    <div class="grid grid-cols-12 gap-4">

        {{-- Focus today + daily goal --}}
        <section class="ff-card ff-card--dark ff-on-dark col-span-12 flex min-h-[260px] flex-col justify-between gap-8 lg:col-span-6" aria-labelledby="focus-today">
            <div class="flex items-start justify-between gap-4">
                <h2 id="focus-today" class="ff-h2">Focus today</h2>
                <a href="{{ route('analytics.index', ['period' => 'daily']) }}" class="ff-chip ff-chip--plain">Today's report</a>
            </div>

            <div>
                <p class="ff-num text-[clamp(3.4rem,7vw,5.4rem)] leading-[0.95]">{{ Format::duration($summary['focus_seconds']) }}</p>

                <div class="mt-6">
                    <div class="mb-2 flex items-baseline justify-between text-sm">
                        <span class="ff-muted">Daily focus goal</span>
                        <span class="font-semibold tabular-nums">{{ $goalPercent }}%</span>
                    </div>
                    <div class="ff-bar ff-bar--lg" style="--to: {{ $goalPercent / 100 }}" role="progressbar" aria-label="Daily focus goal" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $goalPercent }}"><i></i></div>
                    <p class="ff-muted mt-2 text-sm">{{ Format::duration($summary['focus_seconds']) }} of {{ Format::duration($goalSeconds) }}</p>
                </div>
            </div>
        </section>

        {{-- Tasks done --}}
        <section class="ff-card col-span-6 flex flex-col justify-between gap-6 lg:col-span-3" aria-labelledby="tasks-done">
            <h2 id="tasks-done" class="ff-h2">Tasks done</h2>
            <div>
                <p class="ff-num text-[clamp(3rem,5vw,4.4rem)] leading-none">{{ $summary['tasks_completed'] }}</p>
                <p class="ff-muted mt-2 text-sm">
                    @if ($openToday > 0)
                        {{ $openToday }} still open for today
                    @else
                        Nothing else due today
                    @endif
                </p>
            </div>
        </section>

        {{-- Pomodoro sessions --}}
        <section class="ff-card ff-card--lime col-span-6 flex flex-col justify-between gap-6 lg:col-span-3" aria-labelledby="sessions">
            <h2 id="sessions" class="ff-h2">Pomodoros</h2>
            <div>
                <p class="ff-num text-[clamp(3rem,5vw,4.4rem)] leading-none">{{ $summary['sessions'] }}</p>
                <p class="mt-2 text-sm font-medium">
                    @if ($summary['sessions'] > 0)
                        {{ Format::duration($summary['avg_seconds']) }} on average
                    @else
                        None completed yet
                    @endif
                </p>
            </div>
        </section>

        {{-- Weekly Focus Tracker: one horizontal bar per day --}}
        <section class="ff-card col-span-12 lg:col-span-7" aria-labelledby="week-tracker">
            <div class="ff-card-head">
                <h2 id="week-tracker" class="ff-h2">Weekly focus tracker</h2>
                <a href="{{ route('analytics.index') }}" class="ff-chip ff-chip--plain">{{ Format::duration($weekTotal) }} this week</a>
            </div>

            <div class="ff-week">
                @foreach ($week as $day)
                    <div class="ff-week__row @if ($day['is_today']) is-today @endif @if ($day['is_future']) is-future @endif">
                        <span class="ff-week__day">{{ $day['label'] }}</span>
                        <div class="ff-bar" style="--to: {{ $day['percent'] / 100 }}" role="img" aria-label="{{ $day['label'] }}: {{ Format::duration($day['seconds']) }}"><i></i></div>
                        <span class="ff-week__time">{{ Format::duration($day['seconds']) }}</span>
                    </div>
                @endforeach
            </div>

            <p class="ff-muted mt-4 text-[13px]">Bars scale to your daily goal or your best day this week.</p>
        </section>

        {{-- Today's tasks --}}
        <section class="ff-card col-span-12 lg:col-span-5" aria-labelledby="todays-tasks">
            <div class="ff-card-head">
                <h2 id="todays-tasks" class="ff-h2">Today's tasks</h2>
                <a href="{{ route('tasks.index') }}" class="ff-chip ff-chip--plain">All tasks</a>
            </div>

            @forelse ($todayTasks as $task)
                @if ($loop->first)<ul class="ff-divide">@endif
                    <li class="ff-row @if ($task->isCompleted()) is-done @endif"
                        data-task
                        data-status="{{ $task->status }}"
                        data-status-url="{{ route('tasks.status', $task) }}">
                        <label class="ff-check" aria-label="Mark {{ $task->title }} as completed">
                            <input type="checkbox" data-task-toggle @checked($task->isCompleted())>
                            <span class="ff-check__box"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
                        </label>

                        <div class="min-w-0 flex-1 pl-2">
                            <a href="{{ route('tasks.index', ['q' => $task->title]) }}" class="ff-task__title block truncate !text-[15px]">{{ $task->title }}</a>
                            <p class="ff-muted truncate text-[13px]">
                                @if ($task->isOverdue($todayKey))
                                    <span class="font-semibold text-alert">Overdue</span> since {{ $task->deadline->format('j M') }}
                                @elseif ($task->deadline && $task->deadline->toDateString() === $todayKey)
                                    Due today
                                @elseif ($task->deadline)
                                    Due {{ $task->deadline->format('j M') }}
                                @else
                                    In progress
                                @endif
                                @if ($task->category) &middot; {{ $task->category->name }} @endif
                            </p>
                        </div>

                        <span class="ff-chip ff-chip--{{ $task->priority }}">{{ ucfirst($task->priority) }}</span>
                    </li>
                @if ($loop->last)</ul>@endif
            @empty
                <div class="ff-empty !border-0 !p-4 !pt-6">
                    <x-doodle name="burst" :size="44" class="text-forest" />
                    <p class="ff-empty__title">Nothing due today</p>
                    <p class="ff-muted max-w-[30ch] text-sm">Tasks in progress or due today show up here.</p>
                    <a href="{{ route('tasks.index') }}" class="ff-btn ff-btn--ghost ff-btn--sm mt-3">Add a task</a>
                </div>
            @endforelse
        </section>

        {{-- Upcoming schedule --}}
        <section class="ff-card ff-card--dark ff-on-dark col-span-12 lg:col-span-5" aria-labelledby="upcoming">
            <div class="ff-card-head">
                <h2 id="upcoming" class="ff-h2">Upcoming schedule</h2>
                <a href="{{ route('calendar.index') }}" class="ff-chip ff-chip--plain">Calendar</a>
            </div>

            @forelse ($upcoming as $event)
                @php($start = $event->startLocal($user->timezone))
                @if ($loop->first)<ul class="ff-divide">@endif
                    <li class="flex items-center gap-4 py-3">
                        <div class="grid h-14 w-14 flex-none place-items-center rounded-2xl bg-charcoal text-center leading-none">
                            <span class="font-display text-xl font-bold">{{ $start->format('j') }}</span>
                            <span class="ff-muted mt-1 text-[11px] font-semibold">{{ $start->format('M') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $event->title }}</p>
                            <p class="ff-muted text-[13px]">{{ $start->isSameDay($local) ? 'Today' : $start->format('D') }}, {{ $start->format('H:i') }} to {{ $event->endLocal($user->timezone)->format('H:i') }}</p>
                        </div>
                    </li>
                @if ($loop->last)</ul>@endif
            @empty
                <div class="grid justify-items-start gap-3 py-2">
                    <x-doodle name="orbit" :size="56" class="text-lime" />
                    <p class="ff-muted max-w-[32ch] text-sm">No upcoming events. Block out time for the work that matters.</p>
                    <a href="{{ route('calendar.index') }}" class="ff-btn ff-btn--ghost-dark ff-btn--sm">Open calendar</a>
                </div>
            @endforelse
        </section>

        {{-- Weekly summary + goals --}}
        <section class="ff-card col-span-12 lg:col-span-7" aria-labelledby="weekly-summary">
            <div class="ff-card-head">
                <h2 id="weekly-summary" class="ff-h2">This week</h2>
                @if ($weekDelta !== null)
                    <span class="ff-chip {{ $weekDelta >= 0 ? 'ff-chip--ok' : 'ff-chip--plain' }}">
                        {{ $weekDelta >= 0 ? '+' : '' }}{{ $weekDelta }}% vs last week
                    </span>
                @endif
            </div>

            <dl class="grid grid-cols-3 gap-3">
                <div class="ff-tile">
                    <dt class="ff-muted text-[13px]">Focus time</dt>
                    <dd class="ff-num mt-1 text-2xl">{{ Format::duration($weekTotal) }}</dd>
                </div>
                <div class="ff-tile">
                    <dt class="ff-muted text-[13px]">Daily average</dt>
                    <dd class="ff-num mt-1 text-2xl">{{ Format::duration($weekAverage) }}</dd>
                </div>
                <div class="ff-tile">
                    <dt class="ff-muted text-[13px]">Tasks done</dt>
                    <dd class="ff-num mt-1 text-2xl">{{ $weekTasks }}</dd>
                </div>
            </dl>

            <div class="mt-6">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-display text-base font-semibold">Goals</h3>
                    <a href="{{ route('goals.index') }}" class="text-sm font-semibold underline decoration-lime decoration-[3px] underline-offset-4">Manage</a>
                </div>

                @forelse ($goals as $item)
                    @php
                        $goal = $item['goal'];
                        $progress = $item['progress'];
                        $unit = $goal->goal_type === 'focus_minutes' ? 'min' : 'tasks';
                    @endphp
                    <div class="@if (! $loop->first) mt-4 @endif">
                        <div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                            <span class="truncate font-semibold">{{ $goal->title }}</span>
                            <span class="ff-muted flex-none tabular-nums">{{ $progress['actual'] }} / {{ $progress['target'] }} {{ $unit }}</span>
                        </div>
                        <div class="ff-bar ff-bar--ink" style="--to: {{ $progress['percent'] / 100 }}" role="progressbar" aria-label="{{ $goal->title }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['percent'] }}"><i></i></div>
                    </div>
                @empty
                    <p class="ff-muted text-sm">No active goals. <a href="{{ route('goals.index') }}" class="font-semibold text-asphalt underline decoration-lime decoration-[3px] underline-offset-4">Set one</a> and progress fills in from your sessions and tasks.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
