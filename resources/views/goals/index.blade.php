@extends('layouts.app')

@section('title', 'Goals')
@section('page', 'goals')

@php
    use App\Support\Format;

    $editId = old('_edit_id');
    $stateLabels = ['active' => 'In progress', 'achieved' => 'Achieved', 'upcoming' => 'Upcoming', 'ended' => 'Ended', 'archived' => 'Archived'];
@endphp

@section('content')
    <div class="ff-page-head">
        <div>
            <h1 class="ff-title">Goals</h1>
            <p class="ff-subtitle">Set a target for focus time or finished tasks. Progress fills in from your sessions and tasks, never from typed-in numbers.</p>
        </div>

        <button type="button" class="ff-btn ff-btn--lime" data-dialog-open="goal-dialog" data-mode="create"
                data-fill="{{ json_encode(['start_date' => $today, 'end_date' => $weekEnd, 'status' => 'active']) }}">
            <x-icon name="plus" :size="18" />
            New goal
        </button>
    </div>

    @if ($items->isEmpty())
        <div class="ff-empty">
            <x-doodle name="orbit" :size="72" class="text-forest" />
            <p class="ff-empty__title">Set your first goal</p>
            <p class="ff-muted max-w-[36ch] text-sm">For example: 10 hours of focus this week, or 5 tasks finished by Friday.</p>
            <button type="button" class="ff-btn ff-btn--lime mt-3" data-dialog-open="goal-dialog" data-mode="create"
                    data-fill="{{ json_encode(['start_date' => $today, 'end_date' => $weekEnd, 'status' => 'active']) }}">
                <x-icon name="plus" :size="18" />
                New goal
            </button>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($items as $item)
                @php
                    $goal = $item['goal'];
                    $progress = $item['progress'];
                    $state = $progress['state'];
                    $dark = $state === 'active';
                    $lime = $state === 'achieved';
                    $isMinutes = $goal->goal_type === 'focus_minutes';
                    $payload = [
                        'title' => $goal->title,
                        'description' => $goal->description,
                        'goal_type' => $goal->goal_type,
                        'target_value' => $goal->target_value,
                        'start_date' => $goal->start_date->format('Y-m-d'),
                        'end_date' => $goal->end_date->format('Y-m-d'),
                        'status' => $goal->status,
                    ];
                @endphp

                <article class="ff-card @if ($dark) ff-card--dark ff-on-dark @elseif ($lime) ff-card--lime @endif flex flex-col gap-6 @if (in_array($state, ['ended', 'archived'], true)) opacity-80 @endif">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="ff-h2 break-words">{{ $goal->title }}</h2>
                            @if ($goal->description)
                                <p class="@if ($lime) text-asphalt/70 @else ff-muted @endif mt-1 line-clamp-2 text-sm">{{ $goal->description }}</p>
                            @endif
                        </div>
                        <span class="ff-chip {{ $lime ? 'bg-asphalt text-lime' : ($dark ? 'ff-chip--plain' : 'ff-chip--completed') }} flex-none">{{ $stateLabels[$state] }}</span>
                    </div>

                    <div>
                        <div class="flex items-end justify-between gap-4">
                            <p class="ff-num text-[clamp(2.6rem,4vw,3.4rem)] leading-none">{{ $progress['percent'] }}<span class="text-[0.5em]">%</span></p>
                            <p class="@if ($lime) text-asphalt/75 @else ff-muted @endif pb-1 text-right text-sm tabular-nums">
                                @if ($isMinutes)
                                    {{ Format::duration($progress['actual'] * 60) }} of {{ Format::duration($progress['target'] * 60) }}
                                @else
                                    {{ $progress['actual'] }} of {{ $progress['target'] }} {{ \Illuminate\Support\Str::plural('task', $progress['target']) }}
                                @endif
                            </p>
                        </div>
                        <div class="ff-bar ff-bar--lg mt-4 @unless ($dark || $lime) ff-bar--ink @endunless" style="--to: {{ $progress['percent'] / 100 }}" role="progressbar" aria-label="{{ $goal->title }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['percent'] }}"><i></i></div>
                    </div>

                    <div class="mt-auto flex items-center justify-between gap-3">
                        <p class="@if ($lime) text-asphalt/75 @else ff-muted @endif text-[13px]">
                            {{ $goal->typeLabel() }}, {{ $goal->start_date->format('j M') }} to {{ $goal->end_date->format('j M Y') }}
                        </p>

                        <div class="flex gap-1.5">
                            <button type="button" class="ff-btn {{ $dark ? 'ff-btn--ghost-dark' : 'ff-btn--ghost' }} ff-btn--icon ff-btn--sm"
                                    data-dialog-open="goal-dialog" data-mode="edit"
                                    data-action="{{ route('goals.update', $goal) }}"
                                    data-edit-id="{{ $goal->id }}"
                                    data-edit="{{ json_encode($payload) }}"
                                    aria-label="Edit {{ $goal->title }}">
                                <x-icon name="pencil" :size="16" />
                            </button>

                            <form method="POST" action="{{ route('goals.destroy', $goal) }}"
                                  data-confirm="Delete &quot;{{ $goal->title }}&quot;? Your sessions and tasks are not affected."
                                  data-confirm-title="Delete goal?" data-confirm-label="Delete goal">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ff-btn {{ $dark ? 'ff-btn--ghost-dark' : 'ff-btn--ghost' }} ff-btn--icon ff-btn--sm" aria-label="Delete {{ $goal->title }}"><x-icon name="trash-2" :size="16" /></button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection

@push('dialogs')
    <dialog id="goal-dialog" class="ff-dialog" aria-labelledby="goal-dialog-title" @if ($errors->goal->any()) data-open-on-load @endif>
        <div class="ff-dialog__panel">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 id="goal-dialog-title" class="ff-h2" data-dialog-title>{{ $editId ? 'Edit goal' : 'New goal' }}</h2>
                <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" data-dialog-close aria-label="Close"><x-icon name="x" :size="18" /></button>
            </div>

            <form method="POST"
                  action="{{ $editId ? route('goals.update', $editId) : route('goals.store') }}"
                  class="grid gap-4" novalidate
                  data-resource-form
                  data-create-action="{{ route('goals.store') }}"
                  data-edit-method="PATCH"
                  data-title-create="New goal" data-title-edit="Edit goal"
                  data-submit-create="Create goal" data-submit-edit="Save changes">
                @csrf
                <input type="hidden" name="_method" value="PATCH" @disabled(! $editId)>
                <input type="hidden" name="_edit_id" value="{{ $editId }}">

                <x-field name="title" bag="goal" label="Title" maxlength="160" placeholder="10 hours of focus this week" required data-autofocus />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="goal_type" bag="goal" label="Measure" as="select" required data-goal-type>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(old('goal_type', 'focus_minutes') === $value)>{{ $label }}</option>
                        @endforeach
                    </x-field>

                    <div>
                        <x-field name="target_value" bag="goal" label="Target" type="number" min="1" max="100000" inputmode="numeric" required />
                        <p class="ff-hint"><span data-goal-unit>minutes of focus</span></p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="start_date" bag="goal" label="Starts" type="date" required />
                    <x-field name="end_date" bag="goal" label="Ends" type="date" required />
                </div>

                <div class="-mt-1 flex flex-wrap gap-2">
                    <button type="button" class="ff-btn ff-btn--ghost ff-btn--sm" data-range="week" data-today="{{ $today }}">This week</button>
                    <button type="button" class="ff-btn ff-btn--ghost ff-btn--sm" data-range="month" data-today="{{ $today }}">This month</button>
                </div>

                <x-field name="description" bag="goal" label="Notes (optional)" as="textarea" rows="2" maxlength="1000" />

                <x-field name="status" bag="goal" label="Status" as="select" required>
                    <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                    <option value="archived" @selected(old('status') === 'archived')>Archived</option>
                </x-field>

                <div class="mt-2 flex justify-end gap-3">
                    <button type="button" class="ff-btn ff-btn--ghost" data-dialog-close>Cancel</button>
                    <button type="submit" class="ff-btn ff-btn--dark" data-submit-label>{{ $editId ? 'Save changes' : 'Create goal' }}</button>
                </div>
            </form>
        </div>
    </dialog>
@endpush
