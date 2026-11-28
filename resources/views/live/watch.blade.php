@extends('layouts.app')

@section('title', $live->user->name.' LIVE')
@section('body-class', 'no-nav page-live')

@section('content')
    <div class="live" id="live-watch" data-role="viewer" data-cfg='@json($cfg)' data-on-air="{{ $live->isOnAir() ? 1 : 0 }}">
        <video class="live-video" id="live-video" playsinline autoplay></video>

        <div class="live-top-bar">
            <a href="{{ route('live.index') }}" class="icon-btn icon-btn-glass" aria-label="Close"><x-icon name="x" /></a>
            <a href="{{ route('profile.show', $live->user->username) }}" class="live-who">
                <x-avatar :user="$live->user" size="sm" />
                <span><strong>{{ $live->user->name }}</strong><small>{{ $live->title ?: '@'.$live->user->username }}</small></span>
            </a>
            <span class="live-pill">LIVE</span>
            <span class="live-viewers" id="live-viewers"><x-icon name="eye" :size="15" /> <b>0</b></span>
        </div>

        <div class="live-center" id="live-wait">
            @if ($live->isOnAir())
                <span class="mini-spinner big"></span><p>Connecting to the LIVE...</p>
            @else
                <h2>This LIVE has ended</h2>
                <a href="{{ route('profile.show', $live->user->username) }}" class="btn btn-primary btn-sm">View profile</a>
            @endif
        </div>
        <button type="button" class="live-unmute" id="live-unmute" hidden><x-icon name="volume-x" :size="18" /> Tap for sound</button>

        @include('live._chat', ['host' => false])
    </div>

    @if ($live->provider === 'livekit')
        <script src="https://cdn.jsdelivr.net/npm/livekit-client@2.15.7/dist/livekit-client.umd.js"></script>
    @endif
    <script src="{{ asset('js/live.js') }}?v={{ filemtime(public_path('js/live.js')) }}" defer></script>
@endsection
