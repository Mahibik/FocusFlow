<?php

namespace App\Http\Controllers;

use App\Exceptions\TimerException;
use App\Models\PomodoroSession;
use App\Services\TimerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Page + JSON API for the Pomodoro timer. All state transitions are decided
 * by TimerService; this controller only validates input and shapes responses.
 */
class PomodoroController extends Controller
{
    public function __construct(private readonly TimerService $timer)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $playlists = $user->playlists()->orderByDesc('is_favorite')->orderBy('name')->get();

        return view('pomodoro.index', [
            'state' => $this->timer->state($user),
            'tasks' => $user->tasks()->where('status', '!=', 'completed')->orderBy('title')->get(['id', 'title']),
            'playlists' => $playlists,
            'preselectTask' => $request->integer('task') ?: null,
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        return response()->json(['state' => $this->timer->state($request->user())]);
    }

    public function start(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'type' => ['required', Rule::in(PomodoroSession::TYPES)],
            'task_id' => [
                'nullable',
                'integer',
                Rule::exists('tasks', 'id')->where('user_id', $user->id),
            ],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:180'],
        ]);

        return $this->respond(fn () => $this->timer->start(
            $user,
            $data['type'],
            $data['task_id'] ?? null,
            $data['duration_minutes'] ?? null,
        ));
    }

    public function pause(Request $request): JsonResponse
    {
        return $this->respond(fn () => $this->timer->pause($request->user()));
    }

    public function resume(Request $request): JsonResponse
    {
        return $this->respond(fn () => $this->timer->resume($request->user()));
    }

    public function complete(Request $request): JsonResponse
    {
        return $this->respond(fn () => $this->timer->complete($request->user()), reportFinished: true);
    }

    /**
     * "Reset": abandon the current run. It is stored as interrupted and is
     * never counted as focus time.
     */
    public function reset(Request $request): JsonResponse
    {
        return $this->respond(fn () => $this->timer->interrupt($request->user()), reportFinished: true);
    }

    /**
     * "Skip": abandon the current run and tell the client which mode comes next.
     */
    public function skip(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->respond(
            fn () => $this->timer->interrupt($user),
            reportFinished: true,
            extra: fn (?PomodoroSession $session) => [
                'skip_to' => $session && $session->status === PomodoroSession::STATUS_INTERRUPTED
                    ? $this->timer->skipTarget($user, $session)
                    : null,
            ],
        );
    }

    public function notes(Request $request, PomodoroSession $pomodoroSession): JsonResponse
    {
        $this->authorizeOwner($pomodoroSession);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->timer->notes($pomodoroSession, $data['notes'] ?? null);

        return response()->json(['saved' => true]);
    }

    /**
     * Run a timer command and answer with the fresh state. A rejected command
     * (409/422) still returns the current state so the client can re-sync.
     *
     * @param  callable(): ?PomodoroSession  $command
     * @param  null|callable(?PomodoroSession): array<string, mixed>  $extra
     */
    private function respond(callable $command, bool $reportFinished = false, ?callable $extra = null): JsonResponse
    {
        $user = request()->user();

        try {
            $session = $command();
        } catch (TimerException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'state' => $this->timer->state($user),
            ], $e->status);
        }

        $finished = $reportFinished && $session && $session->status === PomodoroSession::STATUS_COMPLETED
            ? $session
            : null;

        return response()->json(array_merge(
            ['state' => $this->timer->state($user, $finished)],
            $extra ? $extra($session) : [],
        ));
    }
}
