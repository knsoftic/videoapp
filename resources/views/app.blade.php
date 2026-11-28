@extends('layouts.app')

@section('title', 'Get the app')

@section('content')
    <x-appbar title="Get the app" :back="route('home')" />

    <div class="narrow-page app-page">
        <div class="app-hero">
            <img class="app-hero-icon" src="{{ pwa_icon('192') }}" alt="" width="96" height="96">
            <h1>{{ $brand['app_name'] }}</h1>
            <p>{{ $brand['tagline'] }}</p>
        </div>

        <div class="app-installed" hidden data-installed-note>
            <x-icon name="check" :size="20" /> The app is installed. Open it from your home screen.
        </div>

        <button type="button" class="btn btn-primary btn-block" data-install-btn hidden>
            <x-icon name="download" :size="20" /> Install app
        </button>

        @if ($brand['android_url'])
            <a href="{{ url($brand['android_url']) }}" class="btn btn-ghost btn-block" download>
                <x-icon name="phone" :size="20" /> Download Android APK
            </a>
        @endif

        <div class="app-steps">
            <h2>Android (Chrome)</h2>
            <ol>
                <li>Open <strong>{{ request()->getHost() }}</strong> in Chrome.</li>
                <li>Tap <strong>Install app</strong> above, or the Chrome menu <strong>&#8942;</strong> and then <strong>Install app</strong> / <strong>Add to Home screen</strong>.</li>
                <li>The app icon appears on your home screen and opens full screen.</li>
            </ol>
            <h2>iPhone (Safari)</h2>
            <ol>
                <li>Open <strong>{{ request()->getHost() }}</strong> in Safari.</li>
                <li>Tap the <strong>Share</strong> button and then <strong>Add to Home Screen</strong>.</li>
            </ol>
            <p class="app-note">The app always shows the live website, so every change on the site appears in the app right away. No updates to download.</p>
        </div>
    </div>
@endsection
