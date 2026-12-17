<?php

namespace Tests\Feature;

use App\Models\PomodoroSession;
use App\Models\User;
use App\Services\FocusStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PRD 4.7 / 4.8: only completed focus sessions count, they belong to the
 * user's local day, and the heatmap levels use the agreed thresholds.
 */
class FocusStatsTest extends TestCase
{
    use RefreshDatabase;

    private function session(User $user, string $type, string $status, string $endedAtUtc, int $focused): PomodoroSession
    {
        return PomodoroSession::create([
            'user_id' => $user->id,
            'session_type' => $type,
            'status' => $status,
            'started_at' => CarbonImmutable::parse($endedAtUtc, 'UTC')->subSeconds(max($focused, 1)),
            'ended_at' => CarbonImmutable::parse($endedAtUtc, 'UTC'),
            'duration_seconds' => max($focused, 1),
            'focused_seconds' => $focused,
        ]);
    }

    public function test_only_completed_focus_sessions_are_counted(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);

        $this->session($user, 'focus', 'completed', '2026-11-25 10:00:00', 1500);
        $this->session($user, 'focus', 'interrupted', '2026-11-25 11:00:00', 900);
        $this->session($user, 'short_break', 'completed', '2026-11-25 11:05:00', 300);

        $summary = app(FocusStatsService::class)->daySummary($user, CarbonImmutable::parse('2026-11-25', 'UTC'));

        $this->assertSame(1500, $summary['focus_seconds']);
        $this->assertSame(1, $summary['sessions']);
    }

    public function test_a_session_belongs_to_the_local_day_it_ended_on(): void
    {
        // 18:30 UTC on the 25th is already 01:30 on the 26th in Jakarta (UTC+7).
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $this->session($user, 'focus', 'completed', '2026-11-25 18:30:00', 1500);

        $stats = app(FocusStatsService::class);

        $this->assertSame(0, $stats->daySummary($user, CarbonImmutable::parse('2026-11-25', 'Asia/Jakarta'))['focus_seconds']);
        $this->assertSame(1500, $stats->daySummary($user, CarbonImmutable::parse('2026-11-26', 'Asia/Jakarta'))['focus_seconds']);

        $days = $stats->dailyFocus($user, CarbonImmutable::parse('2026-11-24', 'Asia/Jakarta'), CarbonImmutable::parse('2026-11-27', 'Asia/Jakarta'));
        $this->assertSame(1500, $days['2026-11-26']['seconds']);
        $this->assertSame(0, $days['2026-11-25']['seconds']);
    }

    public function test_the_same_instant_lands_on_different_days_for_different_timezones(): void
    {
        $utcUser = User::factory()->create(['timezone' => 'UTC']);
        $this->session($utcUser, 'focus', 'completed', '2026-11-25 18:30:00', 1500);

        $this->assertSame(
            1500,
            app(FocusStatsService::class)->daySummary($utcUser, CarbonImmutable::parse('2026-11-25', 'UTC'))['focus_seconds'],
        );
    }

    public function test_heatmap_levels_use_the_thresholds_from_the_prd(): void
    {
        $stats = app(FocusStatsService::class);

        $this->assertSame(0, $stats->level(0));
        $this->assertSame(1, $stats->level(1));
        $this->assertSame(1, $stats->level(3599));
        $this->assertSame(2, $stats->level(3600));
        $this->assertSame(2, $stats->level(7200));
        $this->assertSame(3, $stats->level(7201));
        $this->assertSame(3, $stats->level(14400));
        $this->assertSame(4, $stats->level(14401));
    }
}
