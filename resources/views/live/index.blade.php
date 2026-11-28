@extends('layouts.app')

@section('title', 'LIVE')

@section('content')
    <x-appbar title="LIVE" :back="route('home')" />

    <div class="page-wrap">
        <div class="live-top">
            <h1 class="page-title">LIVE now</h1>
            @if ($mode !== 'off')
                <a href="{{ route('live.create') }}" class="btn btn-primary btn-sm"><x-icon name="live" :size="18" /> Go LIVE</a>
            @endif
        </div>

        @if ($mode === 'off')
            <div class="empty"><div class="empty-icon"><x-icon name="live" :size="34" /></div><h2>LIVE is turned off</h2></div>
        @elseif ($lives->isEmpty())
            <div class="empty">
                <div class="empty-icon"><x-icon name="live" :size="34" /></div>
                <h2>Nobody is live right now</h2>
                <p>Start your own LIVE and your followers get notified.</p>
                <a href="{{ route('live.create') }}" class="btn btn-primary"><x-icon name="live" :size="20" /> Go LIVE</a>
            </div>
        @else
            <div class="live-grid">
                @foreach ($lives as $live)
                    <a href="{{ route('live.show', $live) }}" class="live-card">
                        <x-avatar :user="$live->user" size="xl" />
                        <span class="live-badge">LIVE</span>
                        <strong>{{ $live->user->name }}</strong>
                        <small>{{ $live->title ?: '@'.$live->user->username }}</small>
                        <small class="hint"><x-icon name="eye" :size="13" /> {{ fmt_count($live->viewerCount()) }}</small>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
