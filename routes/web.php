<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\PomodoroController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

/*
|--------------------------------------------------------------------------
| Guest routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

/*
|--------------------------------------------------------------------------
| Authenticated routes. Every controller scopes queries to the logged-in user.
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Tasks & categories
    Route::resource('tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('/tasks/{task}/status', [TaskController::class, 'status'])->name('tasks.status');
    Route::resource('categories', CategoryController::class)->only(['store', 'destroy']);

    // Pomodoro timer (JSON endpoints are consumed by resources/js/pages/pomodoro.js)
    Route::prefix('pomodoro')->name('pomodoro.')->group(function () {
        Route::get('/', [PomodoroController::class, 'index'])->name('index');
        Route::get('/state', [PomodoroController::class, 'state'])->name('state');
        Route::post('/start', [PomodoroController::class, 'start'])->name('start');
        Route::post('/pause', [PomodoroController::class, 'pause'])->name('pause');
        Route::post('/resume', [PomodoroController::class, 'resume'])->name('resume');
        Route::post('/complete', [PomodoroController::class, 'complete'])->name('complete');
        Route::post('/reset', [PomodoroController::class, 'reset'])->name('reset');
        Route::post('/skip', [PomodoroController::class, 'skip'])->name('skip');
        Route::post('/sessions/{pomodoroSession}/notes', [PomodoroController::class, 'notes'])->name('notes');
    });

    // Spotify Embed playlists
    Route::resource('playlists', PlaylistController::class)->only(['store', 'update', 'destroy']);
    Route::patch('/playlists/{playlist}/favorite', [PlaylistController::class, 'favorite'])->name('playlists.favorite');

    // Calendar, schedules & focus heatmap
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::resource('schedules', ScheduleController::class)->only(['store', 'update', 'destroy']);

    // Goals
    Route::resource('goals', GoalController::class)->only(['index', 'store', 'update', 'destroy']);

    // Analytics
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Settings (timer preferences)
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Profile (account)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
