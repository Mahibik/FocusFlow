@extends('layouts.app')

@section('title', 'Settings')
@section('page', 'settings')

@php
    $toggles = [
        ['auto_start_break', 'Start breaks automatically', 'When a focus session ends, the break begins on its own.'],
        ['auto_start_focus', 'Start focus automatically', 'When a break ends, the next focus session begins on its own.'],
        ['sound_enabled', 'Play a sound when a session ends', 'A short chime. Your browser may ask you to allow sound first.'],
    ];
@endphp

@section('content')
    <div class="ff-page-head">
        <div>
            <h1 class="ff-title">Settings</h1>
            <p class="ff-subtitle">Timer lengths and behaviour. Changes apply to sessions you start from now on.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="mx-auto grid max-w-3xl gap-4" novalidate>
        @csrf
        @method('PUT')

        <section class="ff-card" aria-labelledby="durations-h">
            <h2 id="durations-h" class="ff-h2 mb-5">Timer lengths</h2>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="focus_duration" label="Focus (minutes)" type="number" :value="$settings->focus_duration" :min="$limits['focus'][0]" :max="$limits['focus'][1]" inputmode="numeric" :hint="'Between '.$limits['focus'][0].' and '.$limits['focus'][1].'. Default 25.'" required />
                <x-field name="short_break_duration" label="Short break (minutes)" type="number" :value="$settings->short_break_duration" :min="$limits['short_break'][0]" :max="$limits['short_break'][1]" inputmode="numeric" :hint="'Between '.$limits['short_break'][0].' and '.$limits['short_break'][1].'. Default 5.'" required />
                <x-field name="long_break_duration" label="Long break (minutes)" type="number" :value="$settings->long_break_duration" :min="$limits['long_break'][0]" :max="$limits['long_break'][1]" inputmode="numeric" :hint="'Between '.$limits['long_break'][0].' and '.$limits['long_break'][1].'. Default 15.'" required />
                <x-field name="long_break_interval" label="Long break after (focus sessions)" type="number" :value="$settings->long_break_interval" :min="$limits['interval'][0]" :max="$limits['interval'][1]" inputmode="numeric" :hint="'Between '.$limits['interval'][0].' and '.$limits['interval'][1].'. Default 4.'" required />
            </div>
        </section>

        <section class="ff-card" aria-labelledby="goal-h">
            <h2 id="goal-h" class="ff-h2 mb-5">Daily focus goal</h2>
            <div class="max-w-sm">
                <x-field name="daily_focus_goal_minutes" label="Minutes of focus per day" type="number" :value="$settings->daily_focus_goal_minutes" :min="$limits['daily_goal'][0]" :max="$limits['daily_goal'][1]" inputmode="numeric" hint="Drives the progress bar on your Dashboard and the Pomodoro page." required />
            </div>
        </section>

        <section class="ff-card" aria-labelledby="behaviour-h">
            <h2 id="behaviour-h" class="ff-h2 mb-2">Behaviour</h2>

            <ul class="ff-divide">
                @foreach ($toggles as [$name, $title, $help])
                    <li class="py-4">
                        <label class="flex cursor-pointer items-center justify-between gap-6">
                            <span>
                                <span class="block font-semibold">{{ $title }}</span>
                                <span class="ff-muted block text-sm">{{ $help }}</span>
                            </span>
                            <span class="ff-switch">
                                <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $settings->{$name}))>
                                <span class="ff-switch__track"></span>
                            </span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" class="ff-btn ff-btn--ghost" data-reset-defaults data-defaults="{{ json_encode($defaults) }}">Restore defaults</button>
            <button type="submit" class="ff-btn ff-btn--dark ff-btn--lg">Save settings</button>
        </div>
    </form>
@endsection
