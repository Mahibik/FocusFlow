<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Goal;
use App\Models\PomodoroSession;
use App\Models\Playlist;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PRD 4.1 / 6.1: one person must never read or change another person's data,
 * and must not even learn that it exists (404, not 403).
 */
class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $intruder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->intruder = User::factory()->create();
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['dashboard', 'tasks.index', 'pomodoro.index', 'calendar.index', 'goals.index', 'analytics.index', 'settings.edit', 'profile.edit'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }

        $this->postJson(route('pomodoro.start'), ['type' => 'focus'])->assertUnauthorized();
    }

    public function test_tasks_of_other_people_cannot_be_changed_or_deleted(): void
    {
        $task = Task::create(['user_id' => $this->owner->id, 'title' => 'Private', 'priority' => 'low', 'status' => 'pending']);

        $this->actingAs($this->intruder);

        $this->patchJson(route('tasks.status', $task), ['status' => 'completed'])->assertNotFound();
        $this->putJson(route('tasks.update', $task), ['title' => 'Hacked', 'priority' => 'high', 'status' => 'pending'])->assertNotFound();
        $this->deleteJson(route('tasks.destroy', $task))->assertNotFound();

        $this->assertSame('Private', $task->fresh()->title);
        $this->assertSame('pending', $task->fresh()->status);
    }

    public function test_a_task_list_only_shows_own_tasks(): void
    {
        Task::create(['user_id' => $this->owner->id, 'title' => 'Owner secret task', 'priority' => 'low', 'status' => 'pending']);

        $this->actingAs($this->intruder)->get(route('tasks.index'))->assertOk()->assertDontSee('Owner secret task');
        $this->actingAs($this->owner)->get(route('tasks.index'))->assertOk()->assertSee('Owner secret task');
    }

    public function test_a_task_cannot_be_filed_under_someone_elses_category(): void
    {
        $category = Category::create(['user_id' => $this->owner->id, 'name' => 'Owner only', 'color' => '#171717']);

        $this->actingAs($this->intruder)
            ->post(route('tasks.store'), ['title' => 'Sneaky', 'category_id' => $category->id, 'priority' => 'low', 'status' => 'pending'])
            ->assertSessionHasErrorsIn('task', 'category_id');

        $this->assertDatabaseMissing('tasks', ['title' => 'Sneaky']);
    }

    public function test_other_peoples_timer_sessions_notes_goals_schedules_and_playlists_are_off_limits(): void
    {
        $session = PomodoroSession::create([
            'user_id' => $this->owner->id, 'session_type' => 'focus', 'status' => 'completed',
            'started_at' => now()->subHour(), 'ended_at' => now(), 'duration_seconds' => 1500, 'focused_seconds' => 1500,
        ]);
        $goal = Goal::create([
            'user_id' => $this->owner->id, 'title' => 'Owner goal', 'goal_type' => 'focus_minutes', 'target_value' => 600,
            'start_date' => now()->toDateString(), 'end_date' => now()->addWeek()->toDateString(), 'status' => 'active',
        ]);
        $schedule = Schedule::create([
            'user_id' => $this->owner->id, 'title' => 'Owner meeting', 'start_at' => now(), 'end_at' => now()->addHour(),
        ]);
        $playlist = Playlist::create([
            'user_id' => $this->owner->id, 'name' => 'Owner mix',
            'spotify_url' => 'https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M', 'spotify_playlist_id' => '37i9dQZF1DXcBWIGoYBM5M',
        ]);

        $this->actingAs($this->intruder);

        $this->postJson(route('pomodoro.notes', $session), ['notes' => 'x'])->assertNotFound();
        $this->patchJson(route('goals.update', $goal), ['title' => 'x'])->assertNotFound();
        $this->deleteJson(route('goals.destroy', $goal))->assertNotFound();
        $this->patchJson(route('schedules.update', $schedule), ['title' => 'x'])->assertNotFound();
        $this->deleteJson(route('schedules.destroy', $schedule))->assertNotFound();
        $this->deleteJson(route('playlists.destroy', $playlist))->assertNotFound();

        $this->assertNotNull($goal->fresh());
        $this->assertNotNull($schedule->fresh());
        $this->assertNotNull($playlist->fresh());
    }

    public function test_the_timer_state_never_leaks_other_peoples_sessions(): void
    {
        PomodoroSession::create([
            'user_id' => $this->owner->id, 'session_type' => 'focus', 'status' => 'completed',
            'started_at' => now()->subHour(), 'ended_at' => now(), 'duration_seconds' => 1500, 'focused_seconds' => 1500,
        ]);

        $this->actingAs($this->intruder)
            ->getJson(route('pomodoro.state'))
            ->assertOk()
            ->assertJsonPath('state.today.focus_seconds', 0)
            ->assertJsonCount(0, 'state.history');
    }

    public function test_two_people_can_run_timers_at_the_same_time(): void
    {
        $this->actingAs($this->owner)->postJson(route('pomodoro.start'), ['type' => 'focus'])->assertOk();
        $this->actingAs($this->intruder)->postJson(route('pomodoro.start'), ['type' => 'focus'])->assertOk();

        $this->assertSame(2, PomodoroSession::where('status', 'running')->count());
    }
}
