@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h1 class="ff-title">Welcome back</h1>
    <p class="ff-subtitle">Sign in to pick up where you left off.</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 grid gap-5" novalidate>
        @csrf

        <x-field name="email" label="Email" type="email" autocomplete="email" required autofocus />

        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />

        <label class="flex items-center gap-3 text-sm font-medium">
            <span class="ff-switch">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span class="ff-switch__track"></span>
            </span>
            Keep me signed in
        </label>

        <button type="submit" class="ff-btn ff-btn--dark ff-btn--lg w-full">Sign in</button>
    </form>

    <p class="ff-muted mt-8 text-sm">
        New to FocusFlow?
        <a href="{{ route('register') }}" class="font-semibold text-asphalt underline decoration-lime decoration-[3px] underline-offset-4">Create an account</a>
    </p>
@endsection
