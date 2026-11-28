@extends('layouts.app')

@section('title', 'Log in')
@section('body-class', 'no-nav')

@section('content')
    <x-appbar title="" :back="route('home')" />

    <div class="auth">
        <div class="auth-card">
            <div class="auth-head">
                <div class="auth-logo"><x-icon name="play" :size="30" /></div>
                <h1>Welcome back</h1>
                <p>Log in to {{ setting('app_name') }}</p>
            </div>

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf

                <div class="field">
                    <label for="login">Email or username</label>
                    <input id="login" name="login" type="text" class="input @error('login') is-invalid @enderror"
                           value="{{ old('login') }}" autocomplete="username" autocapitalize="off" required autofocus>
                    @error('login') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input id="password" name="password" type="password" class="input @error('password') is-invalid @enderror"
                               autocomplete="current-password" required>
                        <button type="button" class="icon-btn" data-toggle-password aria-label="Show password">
                            <x-icon name="eye" :size="20" class="i-eye" /><x-icon name="eye-off" :size="20" class="i-eye-off" hidden />
                        </button>
                    </div>
                    @error('password') <div class="error">{{ $message }}</div> @enderror
                </div>

                <label class="check">
                    <input type="checkbox" name="remember" value="1" checked> Keep me logged in
                </label>

                <button type="submit" class="btn btn-primary btn-block">Log in</button>
            </form>

            <p class="auth-switch">Don't have an account? <a href="{{ route('register') }}">Sign up</a></p>
        </div>
    </div>
@endsection
