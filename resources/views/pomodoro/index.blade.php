@extends('layouts.app')

@section('title', 'Pomodoro')
@section('page', 'pomodoro')

@php
    use App\Support\Format;

    $today = $state['today'];
    $editId = old('_edit_id');
    $active = $state['active'];
    $idleMode = $active['type'] ?? $state['next']['type'];
    $idleSeconds = $active['duration_seconds'] ?? $state['next']['duration_seconds'];
    $current = $playlists->first();
@endphp

@section('content')
    <div class="ff-page-head" data-hide-in-focus>
        <div>
            <h1 class="ff-title">Pomodoro</h1>
            <p class="ff-subtitle">Pick a task, start the timer, and every finished focus session is logged for you.</p>
        </div>
    </div>

    <div class="ff-timer-layout grid gap-4 lg:grid-cols-12"
         data-pomodoro
         data-url-start="{{ route('pomodoro.start') }}"
         data-url-pause="{{ route('pomodoro.pause') }}"
         data-url-resume="{{ route('pomodoro.resume') }}"
         data-url-complete="{{ route('pomodoro.complete') }}"
         data-url-reset="{{ route('pomodoro.reset') }}"
         data-url-skip="{{ route('pomodoro.skip') }}"
         data-url-state="{{ route('pomodoro.state') }}"
         data-notes-url="{{ route('pomodoro.notes', ['pomodoroSession' => '__ID__']) }}"
         data-tz="{{ auth()->user()->timezone }}"
         data-limits="{{ json_encode(config('focusflow.timer.limits')) }}"
         data-preselect-task="{{ $preselectTask }}">

        {{-- ================= Timer ================= --}}
        <section class="ff-card ff-card--dark ff-on-dark ff-timer lg:col-span-8" data-timer data-mode="{{ $idleMode }}" data-state="idle" aria-label="Pomodoro timer" style="padding: clamp(20px, 4vw, 36px)">

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="ff-timer__modes" role="group" aria-label="Timer mode">
                    <button type="button" class="ff-timer__mode" data-mode-btn="focus" aria-pressed="{{ $idleMode === 'focus' ? 'true' : 'false' }}">Focus</button>
                    <button type="button" class="ff-timer__mode" data-mode-btn="short_break" aria-pressed="{{ $idleMode === 'short_break' ? 'true' : 'false' }}">Short break</button>
                    <button type="button" class="ff-timer__mode" data-mode-btn="long_break" aria-pressed="{{ $idleMode === 'long_break' ? 'true' : 'false' }}">Long break</button>
                </div>

                <button type="button" class="ff-btn ff-btn--ghost-dark ff-btn--sm" data-focus-toggle aria-pressed="false">
                    <x-icon name="maximize" :size="16" />
                    <span data-focus-label>Focus mode</span>
                </button>
            </div>

            <div class="ff-timer__dial mt-6">
                <svg class="ff-ring" viewBox="0 0 120 120" aria-hidden="true">
                    <circle class="ff-ring__track" cx="60" cy="60" r="55" pathLength="100"/>
                    <circle class="ff-ring__value" data-ring cx="60" cy="60" r="55" pathLength="100" stroke-dasharray="100" stroke-dashoffset="0"/>
                </svg>

                <div class="ff-timer__center" role="timer" aria-label="Time remaining">
                    <span class="ff-timer__label" data-label>{{ ['focus' => 'Focus', 'short_break' => 'Short break', 'long_break' => 'Long break'][$idleMode] }}</span>
                    <div class="ff-timer__digits" data-digits aria-hidden="true">{{ Format::clock($idleSeconds) }}</div>
                    <p class="ff-timer__sub" data-sub></p>
                </div>

                <x-doodle name="star" :size="26" class="absolute left-[6%] top-[14%] text-lime opacity-80" />
                <x-doodle name="squiggle" :size="48" class="absolute bottom-[10%] right-[2%] text-paper opacity-30" />
            </div>

            <div class="mt-6 flex flex-col items-center gap-5">
                <div class="ff-controls">
                    <button type="button" class="ff-btn ff-btn--lime ff-btn--lg" data-primary aria-label="Start focus">
                        <span class="ff-primary-swap"><x-icon name="play" :size="20" /><span>Start focus</span></span>
                    </button>
                    <button type="button" class="ff-btn ff-btn--ghost-dark ff-btn--icon" data-reset disabled aria-label="Reset timer" title="Reset">
                        <x-icon name="rotate-ccw" :size="18" />
                    </button>
                    <button type="button" class="ff-btn ff-btn--ghost-dark ff-btn--icon" data-skip disabled aria-label="Skip to next mode" title="Skip">
                        <x-icon name="skip-forward" :size="18" />
                    </button>
                </div>

                <div class="ff-cycle" data-cycle role="img" aria-label="{{ $today['cycle_done'] }} of {{ $today['cycle_total'] }} focus sessions before a long break">
                    @for ($i = 0; $i < $today['cycle_total']; $i++)<i @class(['is-done' => $i < $today['cycle_done']])></i>@endfor
                </div>
            </div>

            <div class="mt-8 grid gap-4 border-t border-white/10 pt-6 sm:grid-cols-2">
                <div>
                    <label for="pomodoro-task" class="ff-label">Task</label>
                    <select id="pomodoro-task" class="ff-input ff-input--dark" data-task-select>
                        <option value="">No task linked</option>
                        @foreach ($tasks as $task)
                            <option value="{{ $task->id }}" @selected($preselectTask === $task->id)>{{ $task->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <span class="ff-label" id="length-label">Length</span>
                    <div class="ff-timer__duration" data-duration role="group" aria-labelledby="length-label">
                        <button type="button" data-dur-minus aria-label="One minute shorter"><x-icon name="minus" :size="16" /></button>
                        <input type="number" inputmode="numeric" data-dur-input value="{{ intdiv($idleSeconds, 60) }}" aria-label="Minutes">
                        <button type="button" data-dur-plus aria-label="One minute longer"><x-icon name="plus" :size="16" /></button>
                        <span>min</span>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-baseline justify-between">
                        <label for="pomodoro-notes" class="ff-label">Session notes</label>
                        <span class="ff-muted text-[13px]" data-notes-status aria-live="polite"></span>
                    </div>
                    <textarea id="pomodoro-notes" class="ff-input ff-input--dark" rows="2" maxlength="2000" data-notes placeholder="What are you working on? Anything to remember?"></textarea>
                </div>
            </div>

            <p class="sr-only" data-sr-status role="status" aria-live="polite"></p>
        </section>

        {{-- ================= Side column ================= --}}
        <div class="grid content-start gap-4 lg:col-span-4" data-hide-in-focus>

            <section class="ff-card" aria-labelledby="today-h">
                <h2 id="today-h" class="ff-h2 mb-4">Today</h2>

                <dl class="grid grid-cols-2 gap-3">
                    <div class="ff-tile">
                        <dt class="ff-muted text-[13px]">Focus time</dt>
                        <dd class="ff-num mt-1 text-2xl" data-today-focus>{{ Format::duration($today['focus_seconds']) }}</dd>
                    </div>
                    <div class="ff-tile">
                        <dt class="ff-muted text-[13px]">Sessions</dt>
                        <dd class="ff-num mt-1 text-2xl" data-today-sessions>{{ $today['focus_sessions'] }}</dd>
                    </div>
                </dl>

                <div class="mt-5">
                    <div class="mb-2 flex items-baseline justify-between text-sm">
                        <span class="font-semibold">Daily focus goal</span>
                        <span class="font-semibold tabular-nums" data-goal-percent>{{ $today['goal_percent'] }}%</span>
                    </div>
                    <div class="ff-bar ff-bar--ink" data-goal-bar style="--to: {{ $today['goal_percent'] / 100 }}"><i></i></div>
                    <p class="ff-muted mt-2 text-[13px]" data-goal-text>{{ Format::duration($today['focus_seconds']) }} of {{ Format::duration($today['goal_seconds']) }}</p>
                </div>
            </section>

            <section class="ff-card" aria-labelledby="music-h">
                <div class="ff-card-head">
                    <h2 id="music-h" class="ff-h2">Music</h2>
                    <button type="button" class="ff-btn ff-btn--ghost ff-btn--sm" data-dialog-open="playlist-dialog" data-mode="create">
                        <x-icon name="plus" :size="16" />
                        Add playlist
                    </button>
                </div>

                @if ($playlists->isEmpty())
                    <div class="grid justify-items-start gap-3">
                        <x-doodle name="bubble" :size="52" class="text-forest" />
                        <p class="ff-muted text-sm">Paste a Spotify playlist link to listen while you focus. Playback uses Spotify's own player.</p>
                    </div>
                @else
                    <div class="ff-embed">
                        <iframe data-playlist-frame
                                src="{{ $current->embedUrl() }}"
                                title="Spotify playlist: {{ $current->name }}"
                                height="232" loading="lazy"
                                allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"></iframe>
                    </div>

                    <ul class="ff-divide mt-3">
                        @foreach ($playlists as $playlist)
                            <li class="ff-row !py-2">
                                <button type="button" class="min-w-0 flex-1 truncate text-left text-[15px] font-semibold underline-offset-4 hover:underline"
                                        data-playlist-load="{{ $playlist->embedUrl() }}" data-playlist-title="{{ $playlist->name }}">
                                    {{ $playlist->name }}
                                </button>

                                <form method="POST" action="{{ route('playlists.favorite', $playlist) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm"
                                            aria-pressed="{{ $playlist->is_favorite ? 'true' : 'false' }}"
                                            aria-label="{{ $playlist->is_favorite ? $playlist->name.' is your favourite' : 'Make '.$playlist->name.' your favourite' }}">
                                        <x-icon name="star" :size="16" :class="$playlist->is_favorite ? 'fill-asphalt' : ''" />
                                    </button>
                                </form>

                                <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm"
                                        data-dialog-open="playlist-dialog" data-mode="edit"
                                        data-action="{{ route('playlists.update', $playlist) }}"
                                        data-edit-id="{{ $playlist->id }}"
                                        data-edit="{{ json_encode(['name' => $playlist->name, 'url' => $playlist->spotify_url]) }}"
                                        aria-label="Edit {{ $playlist->name }}">
                                    <x-icon name="pencil" :size="16" />
                                </button>

                                <form method="POST" action="{{ route('playlists.destroy', $playlist) }}"
                                      data-confirm="Remove &quot;{{ $playlist->name }}&quot; from your playlists?"
                                      data-confirm-title="Remove playlist?" data-confirm-label="Remove">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" aria-label="Remove {{ $playlist->name }}"><x-icon name="trash-2" :size="16" /></button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="ff-card" aria-labelledby="history-h">
                <h2 id="history-h" class="ff-h2 mb-2">Today's sessions</h2>
                <ul class="ff-divide" data-history></ul>
                <p class="ff-muted py-2 text-sm" data-history-empty @if (count($state['history']) > 0) hidden @endif>Finished sessions will appear here.</p>
            </section>
        </div>

        <template data-tpl="start"><span class="ff-primary-swap"><x-icon name="play" :size="20" /><span data-primary-label>Start focus</span></span></template>
        <template data-tpl="pause"><span class="ff-primary-swap"><x-icon name="pause" :size="20" /><span>Pause</span></span></template>
        <template data-tpl="resume"><span class="ff-primary-swap"><x-icon name="play" :size="20" /><span>Resume</span></span></template>
    </div>

    {{-- initial timer state; later updates come from the JSON endpoints --}}
    <script type="application/json" id="pomodoro-state">@json($state)</script>
@endsection

@push('dialogs')
    <dialog id="playlist-dialog" class="ff-dialog" aria-labelledby="playlist-dialog-title" @if ($errors->playlist->any()) data-open-on-load @endif>
        <div class="ff-dialog__panel">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2 id="playlist-dialog-title" class="ff-h2" data-dialog-title>{{ $editId ? 'Edit playlist' : 'Add playlist' }}</h2>
                <button type="button" class="ff-btn ff-btn--ghost ff-btn--icon ff-btn--sm" data-dialog-close aria-label="Close"><x-icon name="x" :size="18" /></button>
            </div>

            <form method="POST"
                  action="{{ $editId ? route('playlists.update', $editId) : route('playlists.store') }}"
                  class="grid gap-4" novalidate
                  data-resource-form
                  data-create-action="{{ route('playlists.store') }}"
                  data-edit-method="PUT"
                  data-title-create="Add playlist" data-title-edit="Edit playlist"
                  data-submit-create="Save playlist" data-submit-edit="Save changes">
                @csrf
                <input type="hidden" name="_method" value="PUT" @disabled(! $editId)>
                <input type="hidden" name="_edit_id" value="{{ $editId }}">

                <x-field name="name" bag="playlist" label="Name" maxlength="100" placeholder="Deep work" required data-autofocus />

                <x-field name="url" bag="playlist" label="Spotify playlist link" type="url" maxlength="255" inputmode="url"
                         placeholder="https://open.spotify.com/playlist/..."
                         hint="In Spotify: Share, then Copy link to playlist." required />

                <div class="mt-2 flex justify-end gap-3">
                    <button type="button" class="ff-btn ff-btn--ghost" data-dialog-close>Cancel</button>
                    <button type="submit" class="ff-btn ff-btn--dark" data-submit-label>{{ $editId ? 'Save changes' : 'Save playlist' }}</button>
                </div>
            </form>
        </div>
    </dialog>
@endpush
