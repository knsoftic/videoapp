@extends('layouts.app')

@section('title', isset($backUrl) ? $backTitle : ($tab === 'following' ? 'Following' : 'For You'))
@section('body-class', 'page-feed')

@section('content')
    {{-- Mobile: transparent top bar over the videos --}}
    <div class="feed-top">
        @isset($backUrl)
            <a href="{{ $backUrl }}" class="icon-btn icon-btn-glass" aria-label="Back"><x-icon name="arrow-left" /></a>
            <div class="feed-tabs"><span class="active">{{ $backTitle }}</span></div>
        @else
            @if (setting('live_mode') !== 'off')
                <a href="{{ route('live.index') }}" class="live-pill live-pill-link {{ \App\Models\Live::onAir()->exists() ? 'is-on' : '' }}" aria-label="LIVE">LIVE</a>
            @else
                <a href="{{ route('app') }}" class="icon-btn icon-btn-glass hide-in-app" aria-label="Get the app"><x-icon name="phone" :size="20" /></a>
            @endif
            <nav class="feed-tabs">
                <a href="{{ route('following') }}" class="{{ $tab === 'following' ? 'active' : '' }}">Following</a>
                <a href="{{ route('home') }}" class="{{ $tab === 'foryou' ? 'active' : '' }}">For You</a>
            </nav>
        @endisset
        <a href="{{ route('discover') }}" class="icon-btn icon-btn-glass" aria-label="Search"><x-icon name="search" :size="22" /></a>
    </div>

    <button type="button" class="sound-hint" id="sound-hint" data-action="mute" hidden>
        <x-icon name="volume-x" :size="18" /> Tap to unmute
    </button>

    <div class="feed" id="feed" data-next="{{ $nextUrl }}" data-tab="{{ $tab }}">
        @if (empty($videos))
            <div class="empty feed-empty">
                @if ($tab === 'following')
                    <div class="empty-icon"><x-icon name="users" :size="36" /></div>
                    <h2>Follow creators</h2>
                    <p>Videos from people you follow show up here.</p>
                    <a href="{{ route('discover') }}" class="btn btn-primary"><x-icon name="compass" :size="20" /> Find creators</a>
                @else
                    <div class="empty-icon"><x-icon name="video" :size="36" /></div>
                    <h2>No videos yet</h2>
                    <p>Be the first one to upload a video.</p>
                    <a href="{{ route('videos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="20" /> Upload video</a>
                @endif
            </div>
        @else
            @include('partials.feed-items', ['videos' => $videos])
        @endif
    </div>

    @unless (empty($videos))
        <div class="feed-nav">
            <button type="button" class="icon-btn icon-btn-solid" data-feed-go="-1" aria-label="Previous video"><x-icon name="chevron-up" /></button>
            <button type="button" class="icon-btn icon-btn-solid" data-feed-go="1" aria-label="Next video"><x-icon name="chevron-down" /></button>
        </div>
    @endunless

    @include('partials.sheets')
@endsection
