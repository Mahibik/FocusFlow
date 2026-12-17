<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $schedule = $request->user()->schedules()->create($data);

        return $this->backToCalendar($request, $schedule, 'Schedule created.');
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeOwner($schedule);

        $schedule->update($this->validated($request));

        return $this->backToCalendar($request, $schedule, 'Schedule updated.');
    }

    public function destroy(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeOwner($schedule);

        $schedule->delete();

        return back()->with('status', 'Schedule deleted.');
    }

    /**
     * Forms submit local date-times (datetime-local); they are converted from
     * the user's timezone to UTC before being stored.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validateWithBag('schedule', [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'task_id' => [
                'nullable',
                'integer',
                Rule::exists('tasks', 'id')->where('user_id', $request->user()->id),
            ],
        ]);

        $tz = $request->user()->timezone;
        $data['start_at'] = Carbon::parse($data['start_at'], $tz)->setTimezone('UTC');
        $data['end_at'] = Carbon::parse($data['end_at'], $tz)->setTimezone('UTC');

        return $data;
    }

    private function backToCalendar(Request $request, Schedule $schedule, string $message): RedirectResponse
    {
        $day = $schedule->start_at->copy()->setTimezone($request->user()->timezone)->toDateString();

        return redirect()
            ->route('calendar.index', ['view' => $request->query('view', 'month'), 'date' => $day])
            ->with('status', $message);
    }
}
