<?php

namespace App\Services;

use App\Exceptions\TimerException;
use App\Models\PomodoroSession;
use App\Models\TimerSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Backend state machine for the Pomodoro timer (PRD 4.4, 6, 7.8 integrity rules).
 *
 * The browser only *displays* the countdown. Every duration and status that
 * ends up in the database is computed here from server timestamps, so a
 * tampered or throttled client can neither inflate focus time nor create
 * a second active session.
 *
 * All timestamps are truncated to whole seconds so that server and client
 * arithmetic stays integer-consistent.
 */
class TimerService
{
    public function __construct(private readonly FocusStatsService $stats)
    {
    }

    // ---------------------------------------------------------------------
    // Queries
    // ---------------------------------------------------------------------

    public function active(User $user): ?PomodoroSession
    {
        return PomodoroSession::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [PomodoroSession::STATUS_RUNNING, PomodoroSession::STATUS_PAUSED])
            ->with('task:id,title')
            ->latest('id')
            ->first();
    }

    // ---------------------------------------------------------------------
    // Commands
    // ---------------------------------------------------------------------

    /**
     * Begin a new session. Rejected while another one is running or paused.
     */
    public function start(User $user, string $type, ?int $taskId = null, ?int $minutes = null): PomodoroSession
    {
        return DB::transaction(function () use ($user, $type, $taskId, $minutes) {
            $this->lockUser($user);
            $this->finalizeExpiredWithin($user);

            if ($this->active($user)) {
                throw new TimerException('A timer session is already active.', 409);
            }

            $settings = $user->settings();
            $now = $this->now();

            return PomodoroSession::create([
                'user_id' => $user->id,
                'task_id' => $type === PomodoroSession::TYPE_FOCUS ? $taskId : null,
                'session_type' => $type,
                'status' => PomodoroSession::STATUS_RUNNING,
                'started_at' => $now,
                'last_resumed_at' => $now,
                'duration_seconds' => $this->resolveDuration($settings, $type, $minutes),
                'focused_seconds' => 0,
                'paused_seconds' => 0,
            ]);
        });
    }

    public function pause(User $user): PomodoroSession
    {
        return $this->mutate($user, function (PomodoroSession $session, Carbon $now) {
            if ($session->status !== PomodoroSession::STATUS_RUNNING) {
                throw new TimerException('The timer is not running.', 409);
            }

            $session->focused_seconds = $session->activeSeconds($now);
            $session->status = PomodoroSession::STATUS_PAUSED;
            $session->paused_at = $now;
            $session->last_resumed_at = null;
            $session->save();

            return $session;
        });
    }

    public function resume(User $user): PomodoroSession
    {
        return $this->mutate($user, function (PomodoroSession $session, Carbon $now) {
            if ($session->status !== PomodoroSession::STATUS_PAUSED) {
                throw new TimerException('The timer is not paused.', 409);
            }

            if ($session->paused_at) {
                $session->paused_seconds += max(0, $now->getTimestamp() - $session->paused_at->getTimestamp());
            }

            $session->status = PomodoroSession::STATUS_RUNNING;
            $session->paused_at = null;
            $session->last_resumed_at = $now;
            $session->save();

            return $session;
        });
    }

    /**
     * Mark the active session completed - but only if the server agrees that
     * the planned time has really elapsed.
     */
    public function complete(User $user): PomodoroSession
    {
        return DB::transaction(function () use ($user) {
            $this->lockUser($user);

            $session = $this->active($user);

            if (! $session) {
                throw new TimerException('There is no active timer session.', 409);
            }

            $now = $this->now();
            $tolerance = (int) config('focusflow.timer.completion_tolerance_seconds', 1);

            if ($session->activeSeconds($now) + $tolerance < $session->duration_seconds) {
                throw new TimerException('The session is not finished yet.', 422);
            }

            $this->markCompleted($session, $now);

            return $session->refresh();
        });
    }

    /**
     * Abort the active session ("Reset" / "Skip"). It is stored as
     * interrupted and never counts as focus time. Returns null when nothing
     * was active. If the session had in fact already run its full length,
     * it is completed instead of discarded.
     */
    public function interrupt(User $user): ?PomodoroSession
    {
        return DB::transaction(function () use ($user) {
            $this->lockUser($user);

            $session = $this->active($user);

            if (! $session) {
                return null;
            }

            $now = $this->now();

            if ($session->status === PomodoroSession::STATUS_RUNNING && $session->remainingSeconds($now) <= 0) {
                $this->markCompleted($session, $now);

                return $session->refresh();
            }

            $session->focused_seconds = $session->activeSeconds($now);

            if ($session->status === PomodoroSession::STATUS_PAUSED && $session->paused_at) {
                $session->paused_seconds += max(0, $now->getTimestamp() - $session->paused_at->getTimestamp());
            }

            $session->status = PomodoroSession::STATUS_INTERRUPTED;
            $session->ended_at = $now;
            $session->paused_at = null;
            $session->last_resumed_at = null;
            $session->save();

            return $session->refresh();
        });
    }

    /**
     * If a running session has reached its planned length while the browser
     * was closed or asleep, complete it now (ended_at = the moment it was due).
     */
    public function finalizeExpired(User $user): ?PomodoroSession
    {
        return DB::transaction(function () use ($user) {
            $this->lockUser($user);

            return $this->finalizeExpiredWithin($user);
        });
    }

    public function notes(PomodoroSession $session, ?string $notes): PomodoroSession
    {
        $session->notes = $notes !== null && trim($notes) !== '' ? $notes : null;
        $session->save();

        return $session;
    }

    // ---------------------------------------------------------------------
    // State for the frontend
    // ---------------------------------------------------------------------

    /**
     * Full payload consumed by resources/js/pages/pomodoro.js.
     *
     * @return array<string, mixed>
     */
    public function state(User $user, ?PomodoroSession $finished = null): array
    {
        $autoFinished = $this->finalizeExpired($user);
        $finished ??= $autoFinished;

        $settings = $user->settings();
        $active = $this->active($user);
        $today = $this->todayBlock($user, $settings);

        return [
            'server_now_ms' => (int) floor(microtime(true) * 1000),
            'active' => $active ? $this->payload($active) : null,
            'finished' => $finished ? $this->historyItem($finished) : null,
            'next' => $this->nextMode($user, $settings, $today['focus_sessions']),
            'settings' => [
                'durations' => [
                    PomodoroSession::TYPE_FOCUS => $settings->durationSeconds(PomodoroSession::TYPE_FOCUS),
                    PomodoroSession::TYPE_SHORT_BREAK => $settings->durationSeconds(PomodoroSession::TYPE_SHORT_BREAK),
                    PomodoroSession::TYPE_LONG_BREAK => $settings->durationSeconds(PomodoroSession::TYPE_LONG_BREAK),
                ],
                'long_break_interval' => $settings->long_break_interval,
                'auto_start_break' => $settings->auto_start_break,
                'auto_start_focus' => $settings->auto_start_focus,
                'sound_enabled' => $settings->sound_enabled,
            ],
            'today' => $today,
            'history' => $this->history($user),
        ];
    }

    /**
     * Which break to move to after skipping a focus session / which mode
     * follows a break.
     */
    public function skipTarget(User $user, PomodoroSession $skipped): string
    {
        if ($skipped->session_type !== PomodoroSession::TYPE_FOCUS) {
            return PomodoroSession::TYPE_FOCUS;
        }

        $settings = $user->settings();
        $count = $this->todayBlock($user, $settings)['focus_sessions'];

        return $this->breakTypeAfter($count, $settings);
    }

    // ---------------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------------

    private function now(): Carbon
    {
        return now()->startOfSecond();
    }

    /**
     * Serialise timer commands per user so two tabs cannot race each other.
     */
    private function lockUser(User $user): void
    {
        User::query()->whereKey($user->id)->lockForUpdate()->first();
    }

    /**
     * Run a pause/resume style command on the active session. If the session
     * turns out to have already finished, it is completed (and committed)
     * and the command is rejected afterwards.
     */
    private function mutate(User $user, callable $command): PomodoroSession
    {
        $alreadyFinished = false;

        $result = DB::transaction(function () use ($user, $command, &$alreadyFinished) {
            $this->lockUser($user);

            $session = $this->active($user);

            if (! $session) {
                throw new TimerException('There is no active timer session.', 409);
            }

            $now = $this->now();

            if ($session->status === PomodoroSession::STATUS_RUNNING && $session->remainingSeconds($now) <= 0) {
                $this->markCompleted($session, $now);
                $alreadyFinished = true;

                return $session;
            }

            return $command($session, $now);
        });

        if ($alreadyFinished) {
            throw new TimerException('This session has already finished.', 409);
        }

        return $result->refresh();
    }

    private function finalizeExpiredWithin(User $user): ?PomodoroSession
    {
        $session = $this->active($user);

        if (! $session || $session->status !== PomodoroSession::STATUS_RUNNING) {
            return null;
        }

        $now = $this->now();

        if ($session->remainingSeconds($now) > 0) {
            return null;
        }

        $this->markCompleted($session, $now);

        return $session->refresh();
    }

    /**
     * Finalise a *validated* completion. ended_at is the moment the session
     * was due (never later than now) so that a session that finished while
     * the device slept is attributed to the right day.
     */
    private function markCompleted(PomodoroSession $session, Carbon $now): void
    {
        $endedAt = $now;

        if ($session->status === PomodoroSession::STATUS_RUNNING) {
            $due = $session->expectedEndAt();

            if ($due !== null && $due->lt($now)) {
                $endedAt = Carbon::instance($due);
            }
        } elseif ($session->status === PomodoroSession::STATUS_PAUSED && $session->paused_at) {
            $session->paused_seconds += max(0, $now->getTimestamp() - $session->paused_at->getTimestamp());
        }

        $session->focused_seconds = $session->duration_seconds;
        $session->status = PomodoroSession::STATUS_COMPLETED;
        $session->ended_at = $endedAt;
        $session->paused_at = null;
        $session->last_resumed_at = null;
        $session->save();
    }

    private function resolveDuration(TimerSetting $settings, string $type, ?int $minutes): int
    {
        $limitKey = $type === PomodoroSession::TYPE_FOCUS ? 'focus' : $type;
        [$min, $max] = config("focusflow.timer.limits.{$limitKey}");

        if ($minutes === null) {
            return $settings->durationSeconds($type);
        }

        return max($min, min($max, $minutes)) * 60;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(PomodoroSession $session): array
    {
        return [
            'id' => $session->id,
            'type' => $session->session_type,
            'status' => $session->status,
            'duration_seconds' => $session->duration_seconds,
            'active_seconds' => $session->focused_seconds,
            'last_resumed_at_ms' => $session->last_resumed_at ? $session->last_resumed_at->getTimestamp() * 1000 : null,
            'paused_at_ms' => $session->paused_at ? $session->paused_at->getTimestamp() * 1000 : null,
            'task' => $session->task ? ['id' => $session->task->id, 'title' => $session->task->title] : null,
            'notes' => $session->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function historyItem(PomodoroSession $session): array
    {
        $session->loadMissing('task:id,title');

        return [
            'id' => $session->id,
            'type' => $session->session_type,
            'status' => $session->status,
            'duration_seconds' => $session->duration_seconds,
            'focused_seconds' => $session->focused_seconds,
            'ended_at_ms' => $session->ended_at ? $session->ended_at->getTimestamp() * 1000 : null,
            'task_title' => $session->task?->title,
            'notes' => $session->notes,
        ];
    }

    /**
     * Latest finished sessions of the user's local day, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private function history(User $user): array
    {
        $startOfDay = $user->localNow()->startOfDay()->setTimezone('UTC');

        return PomodoroSession::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [PomodoroSession::STATUS_COMPLETED, PomodoroSession::STATUS_INTERRUPTED])
            ->where('ended_at', '>=', $startOfDay)
            ->with('task:id,title')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (PomodoroSession $s) => $this->historyItem($s))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function todayBlock(User $user, TimerSetting $settings): array
    {
        $summary = $this->stats->daySummary($user, $user->localNow());
        $count = $summary['sessions'];
        $interval = max(1, $settings->long_break_interval);
        $goalSeconds = $settings->daily_focus_goal_minutes * 60;

        return [
            'focus_seconds' => $summary['focus_seconds'],
            'focus_sessions' => $count,
            'goal_seconds' => $goalSeconds,
            'goal_percent' => $goalSeconds > 0 ? min(100, (int) round($summary['focus_seconds'] / $goalSeconds * 100)) : 0,
            // Position inside the current long-break cycle (1..interval, 0 if none yet).
            'cycle_done' => $count === 0 ? 0 : (($count - 1) % $interval) + 1,
            'cycle_total' => $interval,
        ];
    }

    /**
     * What the idle timer should offer next. A break follows a freshly
     * completed focus session; everything else starts with focus.
     *
     * @return array{type:string, duration_seconds:int}
     */
    private function nextMode(User $user, TimerSetting $settings, int $focusSessionsToday): array
    {
        $last = PomodoroSession::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [PomodoroSession::STATUS_COMPLETED, PomodoroSession::STATUS_INTERRUPTED])
            ->latest('id')
            ->first();

        $type = PomodoroSession::TYPE_FOCUS;

        if ($last
            && $last->session_type === PomodoroSession::TYPE_FOCUS
            && $last->status === PomodoroSession::STATUS_COMPLETED
            && $last->ended_at
            && $last->ended_at->gte(now()->subHour())) {
            $type = $this->breakTypeAfter($focusSessionsToday, $settings);
        }

        return [
            'type' => $type,
            'duration_seconds' => $settings->durationSeconds($type),
        ];
    }

    private function breakTypeAfter(int $completedFocusSessions, TimerSetting $settings): string
    {
        $interval = max(1, $settings->long_break_interval);

        return $completedFocusSessions > 0 && $completedFocusSessions % $interval === 0
            ? PomodoroSession::TYPE_LONG_BREAK
            : PomodoroSession::TYPE_SHORT_BREAK;
    }
}
