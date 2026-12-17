@extends('layouts.app')

@section('title', 'Profile')
@section('page', 'profile')

@section('content')
    <div class="ff-page-head">
        <div class="flex items-center gap-4">
            <span class="ff-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
            <div>
                <h1 class="ff-title">Profile</h1>
                <p class="ff-subtitle !mt-1">{{ $user->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" data-no-busy>
            @csrf
            <button type="submit" class="ff-btn ff-btn--ghost">
                <x-icon name="log-out" :size="18" />
                Sign out
            </button>
        </form>
    </div>

    <div class="mx-auto grid max-w-3xl gap-4">
        <section class="ff-card" aria-labelledby="account-h">
            <h2 id="account-h" class="ff-h2 mb-5">Account</h2>

            <form method="POST" action="{{ route('profile.update') }}" class="grid gap-5" novalidate>
                @csrf
                @method('PATCH')

                <x-field name="name" bag="profile" label="Name" :value="$user->name" maxlength="100" autocomplete="name" required />
                <x-field name="email" bag="profile" label="Email" type="email" :value="$user->email" autocomplete="email" required />

                <x-field name="timezone" bag="profile" label="Timezone" as="select" hint="Daily totals, the calendar and the heatmap use your local midnight." required>
                    @foreach ($timezones as $zone)
                        <option value="{{ $zone }}" @selected(old('timezone', $user->timezone) === $zone)>{{ $zone }}</option>
                    @endforeach
                </x-field>

                <div class="flex justify-end">
                    <button type="submit" class="ff-btn ff-btn--dark">Save profile</button>
                </div>
            </form>
        </section>

        <section class="ff-card" aria-labelledby="password-h">
            <h2 id="password-h" class="ff-h2 mb-5">Password</h2>

            <form method="POST" action="{{ route('profile.password') }}" class="grid gap-5" novalidate>
                @csrf
                @method('PUT')

                <x-field name="current_password" bag="password" label="Current password" type="password" autocomplete="current-password" required />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="password" bag="password" label="New password" type="password" autocomplete="new-password" hint="At least 8 characters." required />
                    <x-field name="password_confirmation" bag="password" label="Confirm new password" type="password" autocomplete="new-password" required />
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="ff-btn ff-btn--dark">Update password</button>
                </div>
            </form>
        </section>
    </div>
@endsection
