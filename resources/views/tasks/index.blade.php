@extends('layouts.app')

@section('title', 'Tasks')
@section('page', 'tasks')

@php
    use App\Models\Task;
    use App\Support\Format;

    $hasFilters = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    $editId = old('_edit_id');
@endphp

@section('content')
    <div class="ff-page-head">
        <div>
            <h1 class="ff-title">Tasks</h1>
            <p class="ff-subtitle">
                @if ($tasks->total() === 0)
                    {{ $hasFilters ? 'No tasks match these filters.' : 'Nothing here yet.' }}
                @else
                    {{ $tasks->total() }} {{ \Illuminate\Support\Str::plural('task', $tasks->total()) }}{{ $hasFilters ? ' match your filters' : '' }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="button" class="ff-btn ff-btn--ghost" data-dialog-open="category-dialog">
                <x-icon name="folder" :size="18" />
                Categories
            </button>
            <button type="button" class="ff-btn ff-btn--lime" data-dialog-open="task-dialog" data-mode="create">
                <x-icon name="plus" :size="18" />
                New task
            </button>
        </div>
    </div>

    {{-- Search + filters (GET, bookmarkable) --}}
    <form method="GET" action="{{ route('tasks.index') }}" role="search" data-no-busy
          class="mb-6 grid gap-3 sm:grid-cols-2 md:grid-cols-[minmax(0,1fr)_11rem_11rem_11rem]">
        <div class="ff-input-icon sm:col-span-2 md:col-span-1">
            <x-icon name="search" :size="18" />
            <input type="search" name="q" value="{{ $filters['q'] }}" class="ff-input" placeholder="Search tasks" aria-label="Search tasks">
        </div>

        <select name="status" class="ff-input" data-autosubmit aria-label="Filter by status">
            <option value="">All statuses</option>
            @foreach (Task::STATUS_LABELS as $value => $label)
                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="priority" class="ff-input" data-autosubmit aria-label="Filter by priority">
            <option value="">All priorities</option>
            @foreach (Task::PRIORITIES as $value)
                <option value="{{ $value }}" @selected($filters['priority'] === $value)>{{ ucfirst($value) }}</option>
            @endforeach
        </select>

        <select name="category" class="ff-input col-span-2 sm:col-span-1" data-autosubmit aria-label="Filter by category">
            <option value="">All categories</option>
            <option value="none" @selected($filters['category'] === 'none')>No category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) $filters['category'] === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>

        @if ($hasFilters)
            <a href="{{ route('tasks.index') }}" class="ff-btn ff-btn--ghost ff-btn--sm w-fit sm:col-span-2 md:col-span-4">
                <x-icon name="x" :size="14" />
                Clear filters
            </a>
        @endif
    </form>

    @if ($tasks->isEmpty())
        <div class="ff-empty">
            <x-doodle :name="$hasFilters ? 'loop' : 'arrow'" :size="64" class="text-forest" />
            @if ($hasFilters)
                <p class="ff-empty__title">No matches</p>
                <p class="ff-muted max-w-[34ch] text-sm">Try a different search, or clear the filters to see everything.</p>
                <a href="{{ route('tasks.index') }}" class="ff-btn ff-btn--ghost mt-3">Clear filters</a>
            @else
                <p class="ff-empty__title">Add your first task</p>
                <p class="ff-muted max-w-[34ch] text-sm">Give it a priority and a deadline, then focus on it with the Pomodoro timer.</p>
                <button type="button" class="ff-btn ff-btn--lime mt-3" data-dialog-open="task-dialog" data-mode="create">
                    <x-icon name="plus" :size="18" />
                    New task
                </button>
            @endif
        </div>
    @else
        <div class="grid gap-3 lg:grid-cols-2">
            @foreach ($tasks as $task)
                @php
                    $overdue = $task->isOverdue($todayKey);
                    $payload = [
                        'title' => $task->title,
                        'description' => $task->description,
                        'category_id' => $task->category_id,
                        'priority' => $task->priority,
                        'status' => $task->status,
                        'deadline' => $task->deadline?->format('Y-m-d'),
                        'estimated_pomodoros' => $task->estimated_pomodoros,
                    ];
                @endphp

                <article class="ff-task @if ($task->isCompleted()) is-done @endif @if ((int) session('highlight') === $task->id) is-new @endif"
                         data-task
                         data-status="{{ $task->status }}"
                         data-status-url="{{ route('tasks.status', $task) }}"
                         data-delete-url="{{ route('tasks.destroy', $task) }}">

                    <label class="ff-check mt-0.5" aria-label="Mark {{ $task->title }} as completed">
                        <input type="checkbox" data-task-toggle @checked($task->isCompleted())>
                        <span class="ff-check__box"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
                    </label>

                    <div class="min-w-0">
                        <h3 class="ff-task__title">{{ $task->title }}</h3>

                        @if ($task->description)
                            <p class="ff-muted mt-1 line-clamp-2 text-sm">{{ $task->description }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="ff-chip ff-chip--{{ $task->priority }}">{{ ucfirst($task->priority) }}</span>

                            <select class="ff-status-select" data-task-status data-status="{{ $task->status }}" aria-label="Status of {{ $task->title }}">
                                @foreach (Task::STATUS_LABELS as $value => $label)
                                    <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>

                            @if ($task->category)
                                <span class="ff-chip ff-chip--plain">
                                    <span class="ff-dot" style="background: {{ Format::hexColor($task->category->color) }}"></span>
                                    {{ $task->category->name }}
                                </span>
                            @endif
                        </div>

                        @if ($task->deadline || $task->estimated_pomodoros || $task->pomodoros_done > 0)
                            <div class="ff-muted mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px]">
                                @if ($task->deadline)
                                    <span class="inline-flex items-center gap-1.5 @if ($overdue) font-semibold text-alert @endif">
                                        <x-icon name="calendar-days" :size="14" />
                                        {{ $overdue ? 'Overdue since' : 'Due' }} {{ $task->deadline->format('j M Y') }}
                                    </span>
                                @endif

                                @if ($task->estimated_pomodoros || $task->pomodoros_done > 0)
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-icon name="timer" :size="14" />
                                        {{ $task->pomodoros_done }}{{ $task->estimated_pomodoros ? ' of '.$task->estimated_pomodoros : '' }} {{ \Illuminate\Support\Str::plural('session', $task->estimated_pomodoros ?: $task->pomodoros_done) }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <a href="{{ route('pomodoro.index', ['task' => $task->id]) }}" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" aria-label="Focus on {{ $task->title }}" title="Focus on this task">
                            <x-icon name="play" :size="16" />
                        </a>
                        <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm"
                                data-dialog-open="task-dialog"
                                data-mode="edit"
                                data-action="{{ route('tasks.update', $task) }}"
                                data-edit-id="{{ $task->id }}"
                                data-edit="{{ json_encode($payload) }}"
                                aria-label="Edit {{ $task->title }}" title="Edit">
                            <x-icon name="pencil" :size="16" />
                        </button>
                        <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" data-task-delete aria-label="Delete {{ $task->title }}" title="Delete">
                            <x-icon name="trash-2" :size="16" />
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">{{ $tasks->links('vendor.pagination.focusflow') }}</div>
    @endif
@endsection

@push('dialogs')
    {{-- Create / edit task: one dialog, filled by resources/js/modules/forms.js --}}
    <dialog id="task-dialog" class="ff-dialog" aria-labelledby="task-dialog-title" @if ($errors->task->any()) data-open-on-load @endif>
        <div class="ff-dialog__panel">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 id="task-dialog-title" class="ff-h2" data-dialog-title>{{ $editId ? 'Edit task' : 'New task' }}</h2>
                <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" data-dialog-close aria-label="Close"><x-icon name="x" :size="18" /></button>
            </div>

            <form method="POST"
                  action="{{ $editId ? route('tasks.update', $editId) : route('tasks.store') }}"
                  class="grid gap-4" novalidate
                  data-resource-form
                  data-create-action="{{ route('tasks.store') }}"
                  data-edit-method="PATCH"
                  data-title-create="New task" data-title-edit="Edit task"
                  data-submit-create="Create task" data-submit-edit="Save changes">
                @csrf
                <input type="hidden" name="_method" value="PATCH" @disabled(! $editId)>
                <input type="hidden" name="_edit_id" value="{{ $editId }}">

                <x-field name="title" bag="task" label="Title" maxlength="160" required data-autofocus />

                <x-field name="description" bag="task" label="Description (optional)" as="textarea" maxlength="2000" rows="3" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="category_id" bag="task" label="Category" as="select">
                        <option value="">No category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </x-field>

                    <x-field name="deadline" bag="task" label="Deadline (optional)" type="date" />

                    <x-field name="priority" bag="task" label="Priority" as="select" required>
                        @foreach (Task::PRIORITIES as $value)
                            <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ ucfirst($value) }}</option>
                        @endforeach
                    </x-field>

                    <x-field name="status" bag="task" label="Status" as="select" required>
                        @foreach (Task::STATUS_LABELS as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', 'pending') === $value)>{{ $label }}</option>
                        @endforeach
                    </x-field>
                </div>

                <x-field name="estimated_pomodoros" bag="task" label="Estimated Pomodoros (optional)" type="number" min="1" max="50" inputmode="numeric"
                         hint="One Pomodoro is one focus session." />

                <div class="mt-2 flex justify-end gap-3">
                    <button type="button" class="ff-btn ff-btn--ghost" data-dialog-close>Cancel</button>
                    <button type="submit" class="ff-btn ff-btn--dark" data-submit-label>{{ $editId ? 'Save changes' : 'Create task' }}</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Categories --}}
    <dialog id="category-dialog" class="ff-dialog" aria-labelledby="category-dialog-title" @if ($errors->category->any()) data-open-on-load @endif>
        <div class="ff-dialog__panel">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 id="category-dialog-title" class="ff-h2">Categories</h2>
                <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" data-dialog-close aria-label="Close"><x-icon name="x" :size="18" /></button>
            </div>

            @if ($categories->isNotEmpty())
                <ul class="ff-divide mb-6">
                    @foreach ($categories as $category)
                        <li class="ff-row">
                            <span class="ff-dot" style="background: {{ Format::hexColor($category->color) }}"></span>
                            <span class="min-w-0 flex-1 truncate font-semibold">{{ $category->name }}</span>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                  data-confirm="Tasks in &quot;{{ $category->name }}&quot; stay, they just lose this category."
                                  data-confirm-title="Delete category?" data-confirm-label="Delete category">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" aria-label="Delete category {{ $category->name }}"><x-icon name="trash-2" :size="16" /></button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('categories.store') }}" class="grid gap-4" novalidate>
                @csrf
                <x-field name="name" bag="category" label="New category" maxlength="60" placeholder="e.g. Side project" required />

                <fieldset>
                    <legend class="ff-label">Colour</legend>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($colors as $color)
                            <label class="relative cursor-pointer">
                                <input type="radio" name="color" value="{{ $color }}" class="peer sr-only" @checked(old('color', $colors[0]) === $color)>
                                <span class="block size-8 rounded-full ring-1 ring-inset ring-black/20 peer-checked:ring-2 peer-checked:ring-asphalt peer-checked:ring-offset-2 peer-focus-visible:ring-2 peer-focus-visible:ring-asphalt peer-focus-visible:ring-offset-2" style="background: {{ $color }}"></span>
                                <span class="sr-only">{{ $color }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="flex justify-end">
                    <button type="submit" class="ff-btn ff-btn--dark">Add category</button>
                </div>
            </form>
        </div>
    </dialog>
@endpush
