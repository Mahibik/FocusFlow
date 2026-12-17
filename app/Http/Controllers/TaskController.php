<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $priority = $request->query('priority');
        $category = $request->query('category');

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->with('category')
            ->withCount(['pomodoroSessions as pomodoros_done' => fn ($q) => $q->completedFocus()])
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->when(in_array($status, Task::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when(in_array($priority, Task::PRIORITIES, true), fn ($q) => $q->where('priority', $priority))
            ->when($category === 'none', fn ($q) => $q->whereNull('category_id'))
            ->when(is_numeric($category), fn ($q) => $q->where('category_id', (int) $category))
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderByRaw("CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('tasks.index', [
            'tasks' => $tasks,
            'categories' => $user->categories()->orderBy('name')->get(),
            'filters' => [
                'q' => $search,
                'status' => $status,
                'priority' => $priority,
                'category' => $category,
            ],
            'todayKey' => $user->localNow()->toDateString(),
            'colors' => config('focusflow.category_colors'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $task = $request->user()->tasks()->create($this->validated($request));

        // "highlight" lets the list fade the new card in (PRD 7.9.4).
        return redirect()->route('tasks.index')
            ->with('status', 'Task created.')
            ->with('highlight', $task->id);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->authorizeOwner($task);

        $task->update($this->validated($request));

        return back()->with('status', 'Task updated.');
    }

    /**
     * Quick status change (task checkbox). Answers JSON for the fetch-based
     * UI and falls back to a redirect for plain form posts.
     */
    public function status(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorizeOwner($task);

        $data = $request->validate([
            'status' => ['required', Rule::in(Task::STATUSES)],
        ]);

        $task->update(['status' => $data['status']]);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => $task->status,
                'label' => $task->statusLabel(),
                'completed' => $task->isCompleted(),
            ]);
        }

        return back()->with('status', $task->isCompleted() ? 'Task completed.' : 'Task reopened.');
    }

    /**
     * Deleting a task keeps its Pomodoro history: pomodoro_sessions.task_id
     * is nulled by the foreign key (ON DELETE SET NULL).
     */
    public function destroy(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $this->authorizeOwner($task);

        $task->delete();

        if ($request->wantsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Task deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validateWithBag('task', [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $request->user()->id),
            ],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'status' => ['required', Rule::in(Task::STATUSES)],
            'deadline' => ['nullable', 'date'],
            'estimated_pomodoros' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
    }
}
