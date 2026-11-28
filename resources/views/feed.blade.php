@extends('layouts.app')

@section('title', isset($backUrl) ? $backTitle : 'For You')
@section('body-class', 'page-feed')

@section('content')
    {{-- Mobile: transparent top bar over the videos --}}
    <div class="feed-top">
        @isset($backUrl)
            <a href="{{ $backUrl }}" class="icon-btn icon-btn-glass" aria-label="Back"><x-icon name="arrow-left" /></a>
            <div class="feed-tab">{{ $backTitle }}</div>
        @else
            <a href="{{ route('home') }}" class="logo logo-sm">
                <span class="logo-mark"><x-icon name="play" :size="14" /></span>
            </a>
            <div class="feed-tab">For You</div>
        @endisset
        @guest
            <a href="{{ route('login') }}" class="chip">Log in</a>
        @else
            <a href="{{ route('videos.create') }}" class="icon-btn icon-btn-glass" aria-label="Upload video"><x-icon name="upload" :size="20" /></a>
        @endguest
    </div>

    <button type="button" class="sound-hint" id="sound-hint" data-action="mute" hidden>
        <x-icon name="volume-x" :size="18" /> Tap to unmute
    </button>

    <div class="feed" id="feed" data-next="{{ $nextUrl }}">
        @if (empty($videos))
            <div class="empty feed-empty">
                <div class="empty-icon"><x-icon name="video" :size="36" /></div>
                <h2>No videos yet</h2>
                <p>Be the first one to upload a video.</p>
                <a href="{{ route('videos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="20" /> Upload video</a>
            </div>
        @else
            @include('partials.feed-items', ['videos' => $videos])
        @endif
    </div>

    {{-- Desktop: previous / next buttons --}}
    @unless (empty($videos))
        <div class="feed-nav">
            <button type="button" class="icon-btn icon-btn-solid" data-feed-go="-1" aria-label="Previous video"><x-icon name="chevron-up" /></button>
            <button type="button" class="icon-btn icon-btn-solid" data-feed-go="1" aria-label="Next video"><x-icon name="chevron-down" /></button>
        </div>
    @endunless
@endsection
