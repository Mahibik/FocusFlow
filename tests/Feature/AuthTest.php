<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_an_account_with_default_settings_and_starter_categories(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Rani',
            'email' => 'Rani@Example.com',
            'password' => 'correct horse',
            'password_confirmation' => 'correct horse',
            'timezone' => 'Asia/Jakarta',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'rani@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Asia/Jakarta', $user->timezone);
        $this->assertNotSame('correct horse', $user->password, 'password must be stored hashed');
        $this->assertSame(25, $user->settings()->focus_duration);
        $this->assertSame(3, $user->categories()->count());
    }

    public function test_weak_or_mismatched_passwords_are_rejected(): void
    {
        $this->post(route('register.store'), [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->post(route('register.store'), [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'long enough pw', 'password_confirmation' => 'different pw',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_emails_are_rejected_regardless_of_case(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register.store'), [
            'name' => 'Y', 'email' => 'TAKEN@example.com', 'password' => 'long enough pw', 'password_confirmation' => 'long enough pw',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_logout_round_trip(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);

        $this->post(route('login.store'), ['email' => 'ME@example.com', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_wrong_password_does_not_sign_in(): void
    {
        User::factory()->create(['email' => 'me@example.com']);

        $this->post(route('login.store'), ['email' => 'me@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_signed_in_users_are_kept_away_from_the_auth_pages(): void
    {
        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_every_page_renders_for_a_new_user(): void
    {
        $user = User::factory()->create();
        $user->settings();

        $this->actingAs($user);

        foreach (['dashboard', 'tasks.index', 'pomodoro.index', 'calendar.index', 'goals.index', 'analytics.index', 'settings.edit', 'profile.edit'] as $name) {
            $this->get(route($name))->assertOk();
        }

        foreach (['month', 'week', 'day'] as $view) {
            $this->get(route('calendar.index', ['view' => $view]))->assertOk();
        }

        foreach (['daily', 'weekly', 'monthly'] as $period) {
            $this->get(route('analytics.index', ['period' => $period]))->assertOk();
        }
    }
}
