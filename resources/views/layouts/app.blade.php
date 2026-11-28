<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#000000">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('icon.svg') }}" type="image/svg+xml">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
@php
    $me = auth()->user();
    $onHome = request()->routeIs('home', 'videos.show');
    $onUpload = request()->routeIs('videos.create');
    $onProfile = $me && request()->routeIs('profile.show') && request()->route('username') === $me->username;
@endphp
<body class="@yield('body-class')">

    {{-- ===== Desktop: website header ===== --}}
    <header class="site-header">
        <a href="{{ route('home') }}" class="logo">
            <span class="logo-mark"><x-icon name="play" :size="18" /></span>
            {{ config('app.name') }}
        </a>
        <div class="header-actions">
            @auth
                <a href="{{ route('videos.create') }}" class="btn btn-ghost btn-sm"><x-icon name="plus" :size="18" /> Upload</a>
                <a href="{{ route('me') }}" class="header-user" title="Your profile">
                    <span class="avatar avatar-sm" style="background: {{ $me->avatarColor() }}">{{ $me->initial() }}</span>
                    <span class="header-user-name">{{ $me->name }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="icon-btn" type="submit" title="Log out" aria-label="Log out"><x-icon name="logout" :size="20" /></button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Log in</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Sign up</a>
            @endauth
        </div>
    </header>

    {{-- ===== Desktop: left sidebar ===== --}}
    <aside class="sidebar">
        <nav class="side-nav">
            <a href="{{ route('home') }}" class="side-link {{ $onHome ? 'active' : '' }}"><x-icon name="home" /> For You</a>
            <a href="{{ route('videos.create') }}" class="side-link {{ $onUpload ? 'active' : '' }}"><x-icon name="upload" /> Upload</a>
            @auth
                <a href="{{ route('me') }}" class="side-link {{ $onProfile ? 'active' : '' }}"><x-icon name="user" /> Profile</a>
            @endauth
        </nav>
        @guest
            <div class="side-card">
                <p>Log in to upload videos and get your own profile.</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-block">Log in</a>
            </div>
        @endguest
        <div class="side-foot">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
    </aside>

    <main class="main">
        @yield('content')
    </main>

    {{-- ===== Mobile: Android-style bottom navigation ===== --}}
    <nav class="bottom-nav" aria-label="Main">
        <a href="{{ route('home') }}" class="{{ $onHome ? 'active' : '' }}"><x-icon name="home" /><span>Home</span></a>
        <a href="{{ route('videos.create') }}" aria-label="Upload video"><span class="nav-plus"><x-icon name="plus" :size="22" /></span></a>
        @auth
            <a href="{{ route('me') }}" class="{{ $onProfile ? 'active' : '' }}"><x-icon name="user" /><span>Profile</span></a>
        @else
            <a href="{{ route('login') }}" class="{{ request()->routeIs('login', 'register') ? 'active' : '' }}"><x-icon name="login" /><span>Log in</span></a>
        @endauth
    </nav>

    <div id="toast" class="toast" role="status" aria-live="polite" data-message="{{ session('toast') }}"></div>

    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
