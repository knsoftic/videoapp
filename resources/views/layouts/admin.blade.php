<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#000000">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Admin · {{ $brand['app_name'] }}</title>
    <link rel="icon" href="{{ pwa_icon('192') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}?v={{ filemtime(public_path('css/features.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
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
    $nav = [
        ['admin.dashboard', 'Dashboard', 'chart', 'admin.dashboard'],
        ['admin.users.index', 'Users', 'users', 'admin.users.*'],
        ['admin.videos.index', 'Videos', 'video', 'admin.videos.*'],
        ['admin.comments.index', 'Comments', 'comment', 'admin.comments.*'],
        ['admin.sounds.index', 'Sounds', 'music', 'admin.sounds.*'],
        ['admin.live.index', 'LIVE', 'live', 'admin.live.*'],
        ['admin.settings', 'Settings', 'palette', 'admin.settings*'],
    ];
@endphp
<body class="admin theme-{{ $brand['theme'] }}" data-auth="1" data-login-url="{{ route('login') }}">
    <div class="adm">
        <aside class="adm-side" id="adm-side">
            <a href="{{ route('admin.dashboard') }}" class="logo">
                <span class="logo-mark"><x-icon name="play" :size="18" /></span>
                <span class="logo-text">{{ $brand['app_name'] }} <small>Admin</small></span>
            </a>
            <nav class="adm-nav">
                @foreach ($nav as [$route, $label, $icon, $pattern])
                    <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($pattern) ? 'active' : '' }}"><x-icon :name="$icon" /> {{ $label }}</a>
                @endforeach
            </nav>
            <div class="adm-side-foot">
                <a href="{{ route('home') }}" class="side-link"><x-icon name="home" /> Open website</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="side-link"><x-icon name="logout" /> Log out</button>
                </form>
            </div>
        </aside>
        <div class="adm-scrim" id="adm-scrim"></div>

        <div class="adm-main">
            <header class="adm-top">
                <button type="button" class="icon-btn adm-menu" id="adm-menu" aria-label="Menu"><x-icon name="menu" /></button>
                <h1>@yield('title')</h1>
                <div class="adm-top-actions">@yield('actions')</div>
            </header>
            <div class="adm-content">
                @if ($errors->any())
                    <div class="alert">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </div>
        </div>
    </div>

    <div id="toast" class="toast" role="status" aria-live="polite" data-message="{{ session('toast') }}"></div>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
    <script>
        (() => {
            const side = document.getElementById('adm-side');
            const scrim = document.getElementById('adm-scrim');
            const toggle = (open) => { side.classList.toggle('open', open); scrim.classList.toggle('open', open); };
            document.getElementById('adm-menu').addEventListener('click', () => toggle(!side.classList.contains('open')));
            scrim.addEventListener('click', () => toggle(false));
        })();
    </script>
    @stack('scripts')
</body>
</html>
