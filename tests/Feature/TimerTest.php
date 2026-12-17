<?php

namespace Tests\Feature;

use App\Models\PomodoroSession;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PRD 4.3 / 4.4 / 7.8: the server owns time. These tests drive the JSON API
 * with a frozen, travelling clock and assert on what ends up in the database.
 */
class TimerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Carbon $t0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->t0 = Carbon::parse('2026-11-25 09:00:00', 'UTC');
        $this->travelTo($this->t0);
        $this->actingAs($this->user);
    }

    private function at(int $seconds): void
    {
        $this->travelTo($this->t0->copy()->addSeconds($seconds));
    }

    private function start(array $payload = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson(route('pomodoro.start'), array_merge(['type' => 'focus'], $payload));
    }

    public function test_start_creates_one_running_session_with_the_saved_length(): void
    {
        $this->start()
            ->assertOk()
            ->assertJsonPath('state.active.status', 'running')
            ->assertJsonPath('state.active.duration_seconds', 1500);

        $this->assertDatabaseCount('pomodoro_sessions', 1);
    }

    public function test_a_second_session_cannot_be_started_while_one_is_active(): void
    {
        $this->start()->assertOk();
        $this->start()->assertStatus(409)->assertJsonPath('state.active.status', 'running');

        $this->assertDatabaseCount('pomodoro_sessions', 1);
    }

    public function test_completion_is_refused_while_time_is_left(): void
    {
        $this->start();
        $this->at(100);

        $this->postJson(route('pomodoro.complete'))->assertStatus(422);

        $this->assertSame(PomodoroSession::STATUS_RUNNING, PomodoroSession::first()->status);
        $this->assertSame(0, PomodoroSession::completedFocus()->count());
    }

    public function test_completion_accepts_the_full_length_and_stores_server_computed_seconds(): void
    {
        $this->start();
        $this->at(1500);

        $this->postJson(route('pomodoro.complete'))
            ->assertOk()
            ->assertJsonPath('state.active', null)
            ->assertJsonPath('state.finished.status', 'completed')
            ->assertJsonPath('state.today.focus_seconds', 1500)
            ->assertJsonPath('state.today.focus_sessions', 1);

        $session = PomodoroSession::first();
        $this->assertSame(1500, $session->focused_seconds);
        $this->assertTrue($session->ended_at->equalTo($this->t0->copy()->addSeconds(1500)));
    }

    public function test_one_second_of_clock_tolerance_and_no_more(): void
    {
        $this->start();

        $this->at(1498);
        $this->postJson(route('pomodoro.complete'))->assertStatus(422);

        $this->at(1499);
        $this->postJson(route('pomodoro.complete'))->assertOk();
    }

    public function test_paused_time_never_counts_as_focus(): void
    {
        $this->start();

        $this->at(300);
        $this->postJson(route('pomodoro.pause'))
            ->assertOk()
            ->assertJsonPath('state.active.status', 'paused')
            ->assertJsonPath('state.active.active_seconds', 300)
            ->assertJsonPath('state.active.last_resumed_at_ms', null);

        $this->at(900); // 600s on pause
        $this->postJson(route('pomodoro.resume'))->assertOk()->assertJsonPath('state.active.status', 'running');

        // 300s before the pause + 1198s after = 1498s of real focus: not enough.
        $this->at(900 + 1198);
        $this->postJson(route('pomodoro.complete'))->assertStatus(422);

        $this->at(900 + 1200);
        $this->postJson(route('pomodoro.complete'))->assertOk();

        $session = PomodoroSession::first();
        $this->assertSame(1500, $session->focused_seconds);
        $this->assertSame(600, $session->paused_seconds);
    }

    public function test_a_session_that_ended_while_the_device_slept_is_completed_at_its_due_time(): void
    {
        $this->start();
        $this->at(1500 + 3 * 3600); // closed laptop for three extra hours

        $this->getJson(route('pomodoro.state'))
            ->assertOk()
            ->assertJsonPath('state.active', null)
            ->assertJsonPath('state.finished.status', 'completed')
            ->assertJsonPath('state.today.focus_seconds', 1500);

        $session = PomodoroSession::first();
        $this->assertSame(PomodoroSession::STATUS_COMPLETED, $session->status);
        $this->assertTrue($session->ended_at->equalTo($this->t0->copy()->addSeconds(1500)), 'ended_at must be the due time, not the return time');

        // reported once, by the call that finalised it
        $this->getJson(route('pomodoro.state'))->assertJsonPath('state.finished', null);
    }

    public function test_a_paused_session_survives_reloads_and_never_expires_by_itself(): void
    {
        $this->start();
        $this->at(100);
        $this->postJson(route('pomodoro.pause'))->assertOk();

        $this->at(100 + 48 * 3600);

        $this->getJson(route('pomodoro.state'))
            ->assertOk()
            ->assertJsonPath('state.active.status', 'paused')
            ->assertJsonPath('state.active.active_seconds', 100);
    }

    public function test_reset_is_stored_as_interrupted_and_is_not_focus_time(): void
    {
        $this->start();
        $this->at(900);

        $this->postJson(route('pomodoro.reset'))
            ->assertOk()
            ->assertJsonPath('state.active', null)
            ->assertJsonPath('state.today.focus_seconds', 0)
            ->assertJsonPath('state.today.focus_sessions', 0);

        $this->assertSame(PomodoroSession::STATUS_INTERRUPTED, PomodoroSession::first()->status);
    }

    public function test_skipping_a_focus_session_points_to_a_break_and_logs_nothing_as_focus(): void
    {
        $this->start();
        $this->at(60);

        $this->postJson(route('pomodoro.skip'))
            ->assertOk()
            ->assertJsonPath('skip_to', PomodoroSession::TYPE_SHORT_BREAK)
            ->assertJsonPath('state.today.focus_seconds', 0);
    }

    public function test_breaks_never_count_as_focus(): void
    {
        $this->postJson(route('pomodoro.start'), ['type' => 'short_break'])->assertOk();
        $this->at(300);
        $this->postJson(route('pomodoro.complete'))
            ->assertOk()
            ->assertJsonPath('state.today.focus_seconds', 0)
            ->assertJsonPath('state.today.focus_sessions', 0);
    }

    public function test_custom_length_is_validated_and_clamped_by_the_server(): void
    {
        $this->start(['duration_minutes' => 999])->assertStatus(422);
        $this->start(['duration_minutes' => 0])->assertStatus(422);

        $this->start(['duration_minutes' => 30])->assertOk()->assertJsonPath('state.active.duration_seconds', 1800);
    }

    public function test_a_task_belonging_to_someone_else_cannot_be_linked(): void
    {
        $foreign = Task::create(['user_id' => User::factory()->create()->id, 'title' => 'Not yours', 'priority' => 'low', 'status' => 'pending']);

        $this->start(['task_id' => $foreign->id])->assertStatus(422);
        $this->assertDatabaseCount('pomodoro_sessions', 0);
    }

    public function test_deleting_a_task_keeps_the_focus_history(): void
    {
        $task = Task::create(['user_id' => $this->user->id, 'title' => 'Write report', 'priority' => 'low', 'status' => 'pending']);

        $this->start(['task_id' => $task->id])->assertOk();
        $this->at(1500);
        $this->postJson(route('pomodoro.complete'))->assertOk();

        $this->deleteJson(route('tasks.destroy', $task))->assertOk()->assertJsonPath('deleted', true);

        $session = PomodoroSession::first();
        $this->assertNotNull($session, 'session must survive task deletion');
        $this->assertNull($session->task_id);
        $this->assertSame(1500, $session->focused_seconds);
    }

    public function test_a_long_break_is_offered_after_the_configured_number_of_focus_sessions(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->start()->assertOk();
            $this->at(($i + 1) * 1600);
            $this->postJson(route('pomodoro.complete'))->assertOk();
        }

        $this->getJson(route('pomodoro.state'))
            ->assertJsonPath('state.next.type', PomodoroSession::TYPE_LONG_BREAK)
            ->assertJsonPath('state.today.cycle_done', 4);
    }
}
