@extends('layouts.guest')

@section('title', 'Create account')

@section('content')
    <h1 class="ff-title">Create your account</h1>
    <p class="ff-subtitle">It takes a minute. Your tasks and focus history stay private to you.</p>

    <form method="POST" action="{{ route('register.store') }}" class="mt-8 grid gap-5" novalidate>
        @csrf

        {{-- filled from the browser so daily totals use your own midnight --}}
        <input type="hidden" name="timezone" value="{{ old('timezone') }}" data-timezone>

        <x-field name="name" label="Name" autocomplete="name" required autofocus />

        <x-field name="email" label="Email" type="email" autocomplete="email" required />

        <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters." required />

        <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />

        <button type="submit" class="ff-btn ff-btn--dark ff-btn--lg w-full">Create account</button>
    </form>

    <p class="ff-muted mt-8 text-sm">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-asphalt underline decoration-lime decoration-[3px] underline-offset-4">Sign in</a>
    </p>
@endsection
