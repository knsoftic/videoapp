@extends('layouts.app')

@section('title', $sound->label())

@section('content')
    <x-appbar :title="$sound->title" :back="route('discover')" />

    <div class="page-wrap">
        <div class="sound-head">
            <button type="button" class="sound-cover" data-sound-preview="{{ $sound->url() }}" aria-label="Play sound">
                @if ($sound->user)
                    <x-avatar :user="$sound->user" size="xl" />
                @else
                    <span class="sound-cover-note"><x-icon name="music" :size="40" /></span>
                @endif
                <span class="sound-cover-play"><x-icon name="play" :size="26" class="i-play" /><x-icon name="pause" :size="26" class="i-pause" /></span>
            </button>
            <div class="sound-info">
                <h1>{{ $sound->title }}</h1>
                @if ($sound->artist)<p>{{ $sound->artist }}</p>@endif
                @if ($sound->user)<p><a href="{{ route('profile.show', $sound->user->username) }}">{{ '@'.$sound->user->username }}</a></p>@endif
                <p class="hint">{{ fmt_count($videos->count()) }} videos{{ $sound->duration ? ' · '.gmdate('i:s', $sound->duration) : '' }}</p>
                <a href="{{ route('videos.create', ['sound' => $sound->id]) }}" class="btn btn-primary btn-sm"><x-icon name="video" :size="18" /> Use this sound</a>
            </div>
        </div>

        @if ($videos->isEmpty())
            <div class="empty"><p>No videos with this sound yet. Be the first!</p></div>
        @else
            <div class="grid grid-discover">
                @foreach ($videos as $video)
                    @include('partials.video-tile', ['video' => $video, 'showUser' => true])
                @endforeach
            </div>
        @endif
    </div>
@endsection
