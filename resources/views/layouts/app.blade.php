<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#000000">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $brand['tagline'] }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $brand['app_name'] }}">
    <title>@hasSection('title')@yield('title') · @endif{{ $brand['app_name'] }}</title>
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="icon" href="{{ pwa_icon('192') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ pwa_icon('192') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}?v={{ filemtime(public_path('css/features.css')) }}">
    <style>
        :root {
            --accent: {{ $brand['color_primary'] }};
            --accent-2: {{ $brand['color_secondary'] }};
            --accent-rgb: {{ hex_rgb($brand['color_primary']) }};
            --grad: linear-gradient(135deg, {{ $brand['color_primary'] }} 0%, {{ $brand['color_secondary'] }} 100%);
        }
    </style>
</head>
@php
    $me = auth()->user();
    $msgOn = setting('messages_enabled') !== '0';
    $liveOn = setting('live_mode') !== 'off';
    $unread = $me ? $me->unreadCount() + ($msgOn ? $me->unreadMessages() : 0) : 0;
    $onHome = request()->routeIs('home', 'videos.show');
    $onFollowing = request()->routeIs('following');
    $onDiscover = request()->routeIs('discover', 'tag');
    $onInbox = request()->routeIs('inbox', 'messages.*');
    $onLive = request()->routeIs('live.*');
    $onUpload = request()->routeIs('videos.create');
    $onProfile = $me && request()->routeIs('profile.show', 'profile.edit') && (request()->route('username') === $me->username || request()->routeIs('profile.edit'));
@endphp
<body class="theme-{{ $brand['theme'] }} @yield('body-class') {{ in_app() ? 'in-app' : '' }}"
      data-auth="{{ $me ? 1 : 0 }}" data-login-url="{{ route('login') }}" data-sw="{{ asset('sw.js') }}">

    {{-- ===== Desktop: website header ===== --}}
    <header class="site-header">
        <a href="{{ route('home') }}" class="logo">
            <span class="logo-mark"><x-icon name="play" :size="18" /></span>
            <span class="logo-text">{{ $brand['app_name'] }}</span>
        </a>
        <form class="header-search" action="{{ route('discover') }}" method="GET" role="search">
            <x-icon name="search" :size="18" />
            <input type="search" name="q" value="{{ request()->routeIs('discover') ? request('q') : '' }}" placeholder="Search accounts, videos, #tags" aria-label="Search">
        </form>
        <div class="header-actions">
            @auth
                <a href="{{ route('videos.create') }}" class="btn btn-ghost btn-sm"><x-icon name="plus" :size="18" /> Upload</a>
                <a href="{{ route('inbox') }}" class="icon-btn has-badge" title="Inbox" aria-label="Inbox">
                    <x-icon name="bell" :size="21" />@if ($unread)<span class="badge">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                </a>
                <a href="{{ route('me') }}" class="header-user" title="Your profile"><x-avatar :user="$me" size="sm" /></a>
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
            <a href="{{ route('following') }}" class="side-link {{ $onFollowing ? 'active' : '' }}"><x-icon name="users" /> Following</a>
            <a href="{{ route('discover') }}" class="side-link {{ $onDiscover ? 'active' : '' }}"><x-icon name="compass" /> Discover</a>
            @if ($liveOn)
                <a href="{{ route('live.index') }}" class="side-link {{ $onLive ? 'active' : '' }}"><x-icon name="live" /> LIVE</a>
            @endif
            <a href="{{ route('videos.create') }}" class="side-link {{ $onUpload ? 'active' : '' }}"><x-icon name="upload" /> Upload</a>
            @auth
                <a href="{{ route('inbox') }}" class="side-link {{ $onInbox ? 'active' : '' }}"><x-icon name="bell" /> Inbox @if ($unread)<span class="side-badge">{{ $unread }}</span>@endif</a>
                @if ($msgOn)
                    <a href="{{ route('messages.index') }}" class="side-link {{ request()->routeIs('messages.*') ? 'active' : '' }}"><x-icon name="message" /> Messages</a>
                @endif
                <a href="{{ route('me') }}" class="side-link {{ $onProfile ? 'active' : '' }}"><x-icon name="user" /> Profile</a>
                @if ($me->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="side-link"><x-icon name="shield" /> Admin panel</a>
                @endif
            @endauth
        </nav>
        @guest
            <div class="side-card">
                <p>Log in to follow creators, like videos and leave comments.</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-block">Log in</a>
            </div>
        @endguest
        @unless (in_app())
            <a href="{{ route('app') }}" class="side-app" data-install-link>
                <span class="side-app-icon"><x-icon name="phone" :size="20" /></span>
                <span><strong>Get the app</strong><small>Install {{ $brand['app_name'] }} on your phone</small></span>
            </a>
        @endunless
        <div class="side-foot">&copy; {{ date('Y') }} {{ $brand['app_name'] }}</div>
    </aside>

    <main class="main">
        @yield('content')
    </main>

    {{-- ===== Mobile: bottom navigation (app style) ===== --}}
    <nav class="bottom-nav" aria-label="Main">
        <a href="{{ route('home') }}" class="{{ $onHome || $onFollowing ? 'active' : '' }}"><x-icon name="home" /><span>Home</span></a>
        <a href="{{ route('discover') }}" class="{{ $onDiscover ? 'active' : '' }}"><x-icon name="compass" /><span>Discover</span></a>
        <a href="{{ route('videos.create') }}" aria-label="Upload video"><span class="nav-plus"><x-icon name="plus" :size="22" /></span></a>
        <a href="{{ route('inbox') }}" class="{{ $onInbox ? 'active' : '' }} has-badge"><x-icon name="bell" /><span>Inbox</span>@if ($unread)<i class="dot"></i>@endif</a>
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
