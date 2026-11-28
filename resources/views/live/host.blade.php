@extends('layouts.app')

@section('title', 'Go LIVE')
@section('body-class', 'no-nav page-live')

@section('content')
    <div class="live" id="live-host"
         data-role="host"
         data-mode="{{ $mode }}"
         data-store="{{ route('live.store') }}"
         @if ($live) data-resume="{{ route('live.resume', $live) }}" @endif>
        <video class="live-video" id="live-video" playsinline muted autoplay></video>

        <div class="live-top-bar">
            <a href="{{ route('home') }}" class="icon-btn icon-btn-glass" aria-label="Close" id="live-close"><x-icon name="x" /></a>
            <div class="live-who">
                <x-avatar :user="auth()->user()" size="sm" />
                <span><strong>{{ auth()->user()->name }}</strong><small id="live-status">Preview</small></span>
            </div>
            <span class="live-pill" id="live-pill" hidden>LIVE</span>
            <span class="live-viewers" id="live-viewers" hidden><x-icon name="eye" :size="15" /> <b>0</b></span>
        </div>

        @if ($mode === 'off')
            <div class="live-center"><h2>LIVE is turned off</h2><p>An admin can switch it on in Admin &gt; Settings.</p></div>
        @elseif (! $ready)
            <div class="live-center"><h2>LIVE is not set up yet</h2><p>LiveKit keys are missing. An admin can add them in Admin &gt; Settings, or switch to the free mode.</p></div>
        @else
            <div class="live-setup" id="live-setup">
                <input type="text" id="live-title" class="input" maxlength="120" placeholder="Add a title (optional)" value="{{ $live?->title }}">
                <div class="live-setup-actions">
                    <button type="button" class="btn btn-ghost" id="cam-switch" aria-label="Switch camera"><x-icon name="refresh" :size="18" /> Flip camera</button>
                    <button type="button" class="btn btn-primary" id="go-live"><x-icon name="live" :size="20" /> {{ $live ? 'Resume LIVE' : 'Go LIVE' }}</button>
                </div>
                <p class="hint">{{ $mode === 'p2p' ? 'Free mode: works best for small audiences on Wi-Fi.' : 'Streaming through LiveKit.' }}</p>
            </div>
            <div class="live-msg" id="live-msg" hidden></div>
        @endif

        @include('live._chat', ['host' => true])
    </div>

    @if ($mode === 'livekit' && $ready)
        <script src="https://cdn.jsdelivr.net/npm/livekit-client@2.15.7/dist/livekit-client.umd.js"></script>
    @endif
    <script src="{{ asset('js/live.js') }}?v={{ filemtime(public_path('js/live.js')) }}" defer></script>
@endsection
