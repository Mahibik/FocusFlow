{{--
    Schedules + task deadlines for the selected date, with edit/delete.
    Expects: $detail, $view, $date
--}}

@if (empty($detail['schedules']) && empty($detail['deadlines']))
    <div class="grid justify-items-start gap-3 py-1">
        <x-doodle name="orbit" :size="52" class="text-forest" />
        <p class="ff-muted max-w-[32ch] text-sm">Nothing scheduled for this day.</p>
        <button type="button" class="ff-btn ff-btn--ghost ff-btn--sm"
                data-dialog-open="schedule-dialog" data-mode="create"
                data-fill="{{ json_encode(['start_at' => $date.'T09:00', 'end_at' => $date.'T10:00']) }}">
            <x-icon name="plus" :size="16" />
            Add schedule
        </button>
    </div>
@else
    <ul class="ff-divide">
        @foreach ($detail['schedules'] as $schedule)
            <li class="ff-row items-start">
                <p class="w-[92px] flex-none pt-0.5 text-sm font-semibold tabular-nums">{{ $schedule['time'] }}</p>

                <div class="min-w-0 flex-1">
                    <p class="font-semibold leading-snug">{{ $schedule['title'] }}</p>
                    @if ($schedule['description'])
                        <p class="ff-muted mt-0.5 text-sm">{{ $schedule['description'] }}</p>
                    @endif
                    @if ($schedule['task_title'])
                        <span class="ff-chip ff-chip--plain mt-2"><x-icon name="list-checks" :size="13" />{{ $schedule['task_title'] }}</span>
                    @endif
                </div>

                <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm"
                        data-dialog-open="schedule-dialog" data-mode="edit"
                        data-action="{{ route('schedules.update', ['schedule' => $schedule['id'], 'view' => $view]) }}"
                        data-edit-id="{{ $schedule['id'] }}"
                        data-edit="{{ json_encode($schedule['form']) }}"
                        aria-label="Edit {{ $schedule['title'] }}">
                    <x-icon name="pencil" :size="16" />
                </button>

                <form method="POST" action="{{ route('schedules.destroy', $schedule['id']) }}"
                      data-confirm="Delete &quot;{{ $schedule['title'] }}&quot; from your calendar?"
                      data-confirm-title="Delete schedule?" data-confirm-label="Delete schedule">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" aria-label="Delete {{ $schedule['title'] }}"><x-icon name="trash-2" :size="16" /></button>
                </form>
            </li>
        @endforeach

        @foreach ($detail['deadlines'] as $deadline)
            <li class="ff-row">
                <p class="w-[92px] flex-none"><span class="ff-chip ff-chip--plain">Deadline</span></p>
                <p class="min-w-0 flex-1 truncate font-semibold @if ($deadline['completed']) text-mute line-through @endif">{{ $deadline['title'] }}</p>
                @if ($deadline['completed'])<span class="ff-chip ff-chip--completed">Done</span>@endif
            </li>
        @endforeach
    </ul>
@endif
