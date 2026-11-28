@extends('layouts.app')

@section('title', 'Sign up')
@section('body-class', 'no-nav')

@section('content')
    <x-appbar title="" :back="route('home')" />

    <div class="auth">
        <div class="auth-card">
            <div class="auth-head">
                <div class="auth-logo"><x-icon name="play" :size="30" /></div>
                <h1>Create account</h1>
                <p>Join {{ setting('app_name') }} and start sharing videos</p>
            </div>

            <form method="POST" action="{{ route('register') }}" novalidate>
                @csrf

                <div class="field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" type="text" class="input @error('name') is-invalid @enderror"
                           value="{{ old('name') }}" autocomplete="name" required autofocus>
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <span class="input-at">@</span>
                        <input id="username" name="username" type="text" class="input input-has-at @error('username') is-invalid @enderror"
                               value="{{ old('username') }}" autocomplete="username" autocapitalize="off" spellcheck="false" maxlength="30" required>
                    </div>
                    @error('username') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" class="input @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" autocomplete="email" autocapitalize="off" required>
                    @error('email') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input id="password" name="password" type="password" class="input @error('password') is-invalid @enderror"
                               autocomplete="new-password" minlength="6" required>
                        <button type="button" class="icon-btn" data-toggle-password aria-label="Show password">
                            <x-icon name="eye" :size="20" class="i-eye" /><x-icon name="eye-off" :size="20" class="i-eye-off" hidden />
                        </button>
                    </div>
                    @error('password') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input"
                           autocomplete="new-password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Create account</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
        </div>
    </div>
@endsection
