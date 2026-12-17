@extends('layouts.app')

@section('title', 'Calendar')
@section('page', 'calendar')

@php
    use App\Support\Format;

    $editId = old('_edit_id');
    $summary = $detail['summary'];
    $maxTaskSeconds = max(1, collect($summary['by_task'])->max('seconds') ?? 1);
    $newScheduleFill = json_encode(['start_at' => $date.'T09:00', 'end_at' => $date.'T10:00']);
@endphp

@section('content')
    <div class="ff-page-head">
        <div>
            <h1 class="ff-title">Calendar</h1>
            <p class="ff-subtitle">Schedules, task deadlines and a heatmap of the focus time you actually logged.</p>
        </div>

        <button type="button" class="ff-btn ff-btn--lime" data-dialog-open="schedule-dialog" data-mode="create" data-fill="{{ $newScheduleFill }}">
            <x-icon name="plus" :size="18" />
            New schedule
        </button>
    </div>

    {{-- toolbar --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('calendar.index', ['view' => $view, 'date' => $prev]) }}" class="ff-btn ff-btn--ghost ff-btn--icon" aria-label="Previous {{ $view }}"><x-icon name="chevron-left" :size="18" /></a>
            <h2 class="ff-h2 min-w-[10.5rem] px-1 text-center" aria-live="polite">{{ $title }}</h2>
            <a href="{{ route('calendar.index', ['view' => $view, 'date' => $next]) }}" class="ff-btn ff-btn--ghost ff-btn--icon" aria-label="Next {{ $view }}"><x-icon name="chevron-right" :size="18" /></a>
            <a href="{{ route('calendar.index', ['view' => $view]) }}" class="ff-btn ff-btn--ghost ff-btn--sm ml-1">Today</a>
        </div>

        <div class="ff-seg" role="group" aria-label="Calendar view">
            @foreach (['month' => 'Month', 'week' => 'Week', 'day' => 'Day'] as $key => $label)
                <a href="{{ route('calendar.index', ['view' => $key, 'date' => $date]) }}" @if ($view === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-12">

        {{-- ================= Main ================= --}}
        <div class="lg:col-span-8">

            @if ($view === 'month')
                <section class="ff-card" aria-label="Monthly focus heatmap">
                    <dl class="mb-5 grid grid-cols-2 gap-3">
                        <div class="ff-tile">
                            <dt class="ff-muted text-[13px]">Total focus this month</dt>
                            <dd class="ff-num mt-1 text-2xl">{{ Format::duration($monthSeconds) }}</dd>
                        </div>
                        <div class="ff-tile">
                            <dt class="ff-muted text-[13px]">Daily average</dt>
                            <dd class="ff-num mt-1 text-2xl">{{ Format::duration($dailyAverage) }}</dd>
                        </div>
                    </dl>

                    <div class="ff-heat" role="grid" aria-label="{{ $title }}">
                        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow)
                            <div class="ff-heat__dow" role="columnheader">{{ $dow }}</div>
                        @endforeach

                        @foreach ($weeks as $week)
                            @foreach ($week as $cell)
                                <a href="{{ route('calendar.index', ['view' => 'month', 'date' => $cell['date']]) }}"
                                   role="gridcell"
                                   class="ff-heat__cell @unless ($cell['in_month']) is-outside @endunless @if ($cell['is_today']) is-today @endif @if ($cell['is_selected']) is-selected @endif"
                                   data-level="{{ $cell['level'] }}"
                                   @if ($cell['is_selected']) aria-current="date" @endif
                                   aria-label="{{ \Carbon\CarbonImmutable::parse($cell['date'])->format('j F') }}: {{ $cell['seconds'] > 0 ? Format::duration($cell['seconds']).' of focus' : 'no focus time' }}{{ $cell['schedule_count'] ? ', '.$cell['schedule_count'].' '.\Illuminate\Support\Str::plural('event', $cell['schedule_count']) : '' }}{{ $cell['deadline_count'] ? ', '.$cell['deadline_count'].' '.\Illuminate\Support\Str::plural('deadline', $cell['deadline_count']) : '' }}">
                                    <span class="ff-heat__day">{{ $cell['day'] }}</span>
                                    <span>
                                        @if ($cell['seconds'] > 0)<span class="ff-heat__meta block">{{ Format::duration($cell['seconds']) }}</span>@endif
                                        @if ($cell['schedule_count'] || $cell['deadline_count'])
                                            <span class="ff-heat__marks mt-1">
                                                @for ($i = 0; $i < min(3, $cell['schedule_count']); $i++)<i></i>@endfor
                                                @for ($i = 0; $i < min(2, $cell['deadline_count']); $i++)<i class="is-deadline"></i>@endfor
                                            </span>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        @endforeach
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                        <div class="ff-legend" aria-label="Heatmap legend">
                            <i data-level="0" title="No activity"></i>
                            <i data-level="1" title="Under 1 hour"></i>
                            <i data-level="2" title="1 to 2 hours"></i>
                            <i data-level="3" title="2 to 4 hours"></i>
                            <i data-level="4" title="More than 4 hours"></i>
                            <span class="ml-1">None, under 1h, 1-2h, 2-4h, over 4h</span>
                        </div>
                        <p class="ff-muted flex items-center gap-3 text-[12px]">
                            <span class="inline-flex items-center gap-1.5"><span class="ff-heat__marks"><i class="!opacity-100"></i></span> Schedule</span>
                            <span class="inline-flex items-center gap-1.5"><span class="ff-heat__marks"><i class="is-deadline !opacity-100"></i></span> Deadline</span>
                        </p>
                    </div>
                </section>

            @elseif ($view === 'week')
                <div class="grid gap-3">
                    @foreach ($days as $day)
                        <section class="ff-weekcol @if ($day['is_selected']) is-selected @endif" data-level="{{ $day['level'] }}" aria-label="{{ $day['label'] }} {{ $day['day'] }}">
                            <div class="flex items-center justify-between gap-3">
                                <a href="{{ route('calendar.index', ['view' => 'day', 'date' => $day['date']]) }}" class="font-display text-lg font-bold underline-offset-4 hover:underline">
                                    {{ $day['label'] }} {{ $day['day'] }}@if ($day['is_today']) <span class="ff-chip ff-chip--plain ml-1 align-middle">Today</span>@endif
                                </a>
                                <span class="text-sm font-semibold tabular-nums">{{ $day['seconds'] > 0 ? Format::duration($day['seconds']).' focus' : '' }}</span>
                            </div>

                            @if ($day['schedules'] || $day['deadlines'])
                                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                    @foreach ($day['schedules'] as $event)
                                        <span class="ff-event">{{ $event['title'] }}<small>{{ $event['time'] }}</small></span>
                                    @endforeach
                                    @foreach ($day['deadlines'] as $deadline)
                                        <span class="ff-event ff-event--deadline">{{ $deadline['title'] }}<small>Deadline{{ $deadline['completed'] ? ', done' : '' }}</small></span>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-2 text-sm opacity-60">Free day</p>
                            @endif
                        </section>
                    @endforeach
                </div>

            @else
                <section class="ff-card" aria-labelledby="agenda-h">
                    <div class="ff-card-head">
                        <h2 id="agenda-h" class="ff-h2">Daily agenda</h2>
                        <button type="button" class="ff-btn ff-btn--ghost ff-btn--sm" data-dialog-open="schedule-dialog" data-mode="create" data-fill="{{ $newScheduleFill }}">
                            <x-icon name="plus" :size="16" />
                            Add schedule
                        </button>
                    </div>
                    @include('calendar._agenda')
                </section>
            @endif
        </div>

        {{-- ================= Day detail ================= --}}
        <aside class="grid content-start gap-4 lg:col-span-4" aria-label="Details for {{ $detail['label'] }}">

            <section class="ff-card ff-card--dark ff-on-dark" aria-labelledby="detail-h">
                <h2 id="detail-h" class="ff-h2">{{ $detail['label'] }}</h2>

                @if ($summary['sessions'] === 0 && $summary['tasks_completed'] === 0)
                    <div class="mt-4 grid justify-items-start gap-3">
                        <x-doodle name="burst" :size="44" class="text-lime" />
                        <p class="ff-muted max-w-[30ch] text-sm">No focus sessions or finished tasks on this day.</p>
                    </div>
                @else
                    <p class="ff-num mt-4 text-[clamp(2.8rem,5vw,3.8rem)] leading-none">{{ Format::duration($summary['focus_seconds']) }}</p>
                    <p class="ff-muted mt-1 text-sm">of focus time</p>

                    <dl class="mt-5 grid grid-cols-3 gap-2">
                        <div class="ff-tile !p-3">
                            <dt class="ff-muted text-[12px]">Sessions</dt>
                            <dd class="ff-num mt-0.5 text-xl">{{ $summary['sessions'] }}</dd>
                        </div>
                        <div class="ff-tile !p-3">
                            <dt class="ff-muted text-[12px]">Average</dt>
                            <dd class="ff-num mt-0.5 text-xl">{{ Format::duration($summary['avg_seconds']) }}</dd>
                        </div>
                        <div class="ff-tile !p-3">
                            <dt class="ff-muted text-[12px]">Tasks done</dt>
                            <dd class="ff-num mt-0.5 text-xl">{{ $summary['tasks_completed'] }}</dd>
                        </div>
                    </dl>

                    @if (! empty($summary['by_task']))
                        <h3 class="mt-6 font-display text-base font-semibold">Focus by task</h3>
                        <ul class="mt-3 grid gap-3">
                            @foreach ($summary['by_task'] as $row)
                                <li>
                                    <div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                                        <span class="truncate">{{ $row['title'] }}</span>
                                        <span class="ff-muted flex-none tabular-nums">{{ Format::duration($row['seconds']) }}</span>
                                    </div>
                                    <div class="ff-bar" style="--to: {{ round($row['seconds'] / $maxTaskSeconds, 3) }}"><i></i></div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($summary['completed_tasks']->isNotEmpty())
                        <h3 class="mt-6 font-display text-base font-semibold">Completed tasks</h3>
                        <ul class="mt-2 text-sm">
                            @foreach ($summary['completed_tasks'] as $task)
                                <li class="flex items-center gap-2 py-1"><x-icon name="check" :size="15" class="flex-none text-lime" />{{ $task->title }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </section>

            @if ($view !== 'day')
                <section class="ff-card" aria-labelledby="agenda-side-h">
                    <div class="ff-card-head">
                        <h2 id="agenda-side-h" class="ff-h2">Agenda</h2>
                        <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" data-dialog-open="schedule-dialog" data-mode="create" data-fill="{{ $newScheduleFill }}" aria-label="Add schedule on this day">
                            <x-icon name="plus" :size="16" />
                        </button>
                    </div>
                    @include('calendar._agenda')
                </section>
            @endif
        </aside>
    </div>
@endsection

@push('dialogs')
    <dialog id="schedule-dialog" class="ff-dialog" aria-labelledby="schedule-dialog-title" @if ($errors->schedule->any()) data-open-on-load @endif>
        <div class="ff-dialog__panel">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 id="schedule-dialog-title" class="ff-h2" data-dialog-title>{{ $editId ? 'Edit schedule' : 'New schedule' }}</h2>
                <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" data-dialog-close aria-label="Close"><x-icon name="x" :size="18" /></button>
            </div>

            <form method="POST"
                  action="{{ $editId ? route('schedules.update', ['schedule' => $editId, 'view' => $view]) : route('schedules.store', ['view' => $view]) }}"
                  class="grid gap-4" novalidate
                  data-resource-form
                  data-create-action="{{ route('schedules.store', ['view' => $view]) }}"
                  data-edit-method="PATCH"
                  data-title-create="New schedule" data-title-edit="Edit schedule"
                  data-submit-create="Create schedule" data-submit-edit="Save changes">
                @csrf
                <input type="hidden" name="_method" value="PATCH" @disabled(! $editId)>
                <input type="hidden" name="_edit_id" value="{{ $editId }}">

                <x-field name="title" bag="schedule" label="Title" maxlength="160" required data-autofocus />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="start_at" bag="schedule" label="Starts" type="datetime-local" required />
                    <x-field name="end_at" bag="schedule" label="Ends" type="datetime-local" required />
                </div>

                <x-field name="task_id" bag="schedule" label="Linked task (optional)" as="select">
                    <option value="">No task</option>
                    @foreach ($tasks as $task)
                        <option value="{{ $task->id }}" @selected((string) old('task_id') === (string) $task->id)>{{ $task->title }}</option>
                    @endforeach
                </x-field>

                <x-field name="description" bag="schedule" label="Notes (optional)" as="textarea" rows="3" maxlength="2000" />

                <p class="ff-hint -mt-2">Times are in your timezone ({{ $tz }}).</p>

                <div class="mt-2 flex justify-end gap-3">
                    <button type="button" class="ff-btn ff-btn--ghost" data-dialog-close>Cancel</button>
                    <button type="submit" class="ff-btn ff-btn--dark" data-submit-label>{{ $editId ? 'Save changes' : 'Create schedule' }}</button>
                </div>
            </form>
        </div>
    </dialog>
@endpush
