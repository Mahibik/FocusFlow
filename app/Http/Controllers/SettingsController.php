<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.edit', [
            'settings' => $request->user()->settings(),
            'limits' => config('focusflow.timer.limits'),
            'defaults' => config('focusflow.timer.defaults'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $limits = config('focusflow.timer.limits');

        $data = $request->validate([
            'focus_duration' => ['required', 'integer', "between:{$limits['focus'][0]},{$limits['focus'][1]}"],
            'short_break_duration' => ['required', 'integer', "between:{$limits['short_break'][0]},{$limits['short_break'][1]}"],
            'long_break_duration' => ['required', 'integer', "between:{$limits['long_break'][0]},{$limits['long_break'][1]}"],
            'long_break_interval' => ['required', 'integer', "between:{$limits['interval'][0]},{$limits['interval'][1]}"],
            'daily_focus_goal_minutes' => ['required', 'integer', "between:{$limits['daily_goal'][0]},{$limits['daily_goal'][1]}"],
        ]);

        $user = $request->user();
        $user->settings()->update($data + [
            'auto_start_break' => $request->boolean('auto_start_break'),
            'auto_start_focus' => $request->boolean('auto_start_focus'),
            'sound_enabled' => $request->boolean('sound_enabled'),
        ]);

        return back()->with('status', 'Settings saved.');
    }
}
