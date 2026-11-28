@extends('layouts.app')

@section('title', $q !== '' ? 'Search: '.$q : 'Discover')

@section('content')
    <div class="discover-top">
        <form class="search-bar" action="{{ route('discover') }}" method="GET" role="search">
            <x-icon name="search" :size="19" />
            <input type="search" name="q" value="{{ $q }}" placeholder="Search accounts, videos, #tags" aria-label="Search" autocomplete="off">
            @if ($q !== '')
                <a href="{{ route('discover') }}" class="search-clear" aria-label="Clear search"><x-icon name="x" :size="18" /></a>
            @endif
        </form>
    </div>

    <div class="page-wrap">
        @if ($q === '')
            <h1 class="page-title">Discover</h1>
            @unless (in_app())
                <a href="{{ route('app') }}" class="app-banner">
                    <span class="app-banner-icon"><x-icon name="phone" :size="22" /></span>
                    <span><strong>Get the {{ setting('app_name') }} app</strong><small>Install it on your phone in one tap</small></span>
                    <x-icon name="chevron-right" :size="20" />
                </a>
            @endunless
        @endif

        @if ($tags)
            <h2 class="section-title"><x-icon name="hash" :size="18" /> {{ $q === '' ? 'Trending hashtags' : 'Hashtags' }}</h2>
            <div class="chips">
                @foreach ($tags as $tag => $count)
                    <a href="{{ route('tag', $tag) }}" class="chip-tag"><span>#{{ $tag }}</span><small>{{ fmt_count($count) }}</small></a>
                @endforeach
            </div>
        @endif

        @if ($users->isNotEmpty())
            <h2 class="section-title"><x-icon name="users" :size="18" /> {{ $q === '' ? 'Creators to follow' : 'Accounts' }}</h2>
            <div class="user-list">
                @foreach ($users as $person)
                    @include('partials.user-row', ['person' => $person])
                @endforeach
            </div>
        @endif

        <h2 class="section-title"><x-icon name="video" :size="18" /> {{ $q === '' ? 'Popular videos' : 'Videos' }}</h2>
        @if ($videos->isEmpty())
            <div class="empty empty-small">
                <p>{{ $q === '' ? 'No videos yet.' : 'Nothing found for "'.$q.'".' }}</p>
            </div>
        @else
            <div class="grid grid-discover">
                @foreach ($videos as $video)
                    @include('partials.video-tile', ['video' => $video, 'showUser' => true])
                @endforeach
            </div>
        @endif
    </div>
@endsection
