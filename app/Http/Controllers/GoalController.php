<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use App\Services\GoalProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function index(Request $request, GoalProgressService $progress): View
    {
        $user = $request->user();

        $items = $user->goals()
            ->orderByRaw("CASE WHEN status = 'archived' THEN 1 ELSE 0 END")
            ->orderBy('end_date')
            ->get()
            ->map(fn (Goal $goal) => ['goal' => $goal, 'progress' => $progress->progress($goal, $user)]);

        return view('goals.index', [
            'items' => $items,
            'types' => Goal::TYPES,
            'today' => $user->localNow()->toDateString(),
            'weekEnd' => $user->localNow()->endOfWeek()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->goals()->create($this->validated($request));

        return redirect()->route('goals.index')->with('status', 'Goal created.');
    }

    public function update(Request $request, Goal $goal): RedirectResponse
    {
        $this->authorizeOwner($goal);

        $goal->update($this->validated($request));

        return redirect()->route('goals.index')->with('status', 'Goal updated.');
    }

    public function destroy(Goal $goal): RedirectResponse
    {
        $this->authorizeOwner($goal);

        $goal->delete();

        return redirect()->route('goals.index')->with('status', 'Goal deleted.');
    }

    /**
     * Note there is no "current value" input: progress is always derived from
     * Pomodoro sessions / completed tasks by GoalProgressService.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validateWithBag('goal', [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'goal_type' => ['required', Rule::in(array_keys(Goal::TYPES))],
            'target_value' => ['required', 'integer', 'min:1', 'max:100000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(Goal::STATUSES)],
        ]);
    }
}
