@extends('layouts.app')

@section('title', $user->name)

@section('content')
    @php $own = auth()->id() === $user->id; @endphp

    <x-appbar :title="$user->name" :back="$own ? null : route('home')">
        @if ($own)
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="icon-btn" aria-label="Log out"><x-icon name="logout" /></button>
            </form>
        @endif
    </x-appbar>

    <div class="profile">
        <div class="profile-head">
            <span class="avatar avatar-lg" style="background: {{ $user->avatarColor() }}">{{ $user->initial() }}</span>
            <div class="profile-info">
                <h1>{{ $user->name }}</h1>
                <div class="profile-handle">{{ '@'.$user->username }}</div>
                <div class="profile-stats">
                    <div class="stat"><strong>{{ $videos->count() }}</strong><span>{{ Str::plural('Video', $videos->count()) }}</span></div>
                    <div class="stat"><strong>{{ $user->created_at->format('M Y') }}</strong><span>Joined</span></div>
                </div>
                @if ($own)
                    <div class="profile-actions">
                        <a href="{{ route('videos.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" :size="18" /> Upload</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm"><x-icon name="logout" :size="18" /> Log out</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <div class="tabs-line"><div class="tab"><x-icon name="grid" :size="18" /> Videos</div></div>

        @if ($videos->isEmpty())
            <div class="empty">
                <div class="empty-icon"><x-icon name="video" :size="36" /></div>
                <h2>{{ $own ? 'Upload your first video' : 'No videos yet' }}</h2>
                <p>{{ $own ? 'Your videos will show up here.' : $user->name.' has not posted anything yet.' }}</p>
                @if ($own)
                    <a href="{{ route('videos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="20" /> Upload video</a>
                @endif
            </div>
        @else
            <div class="grid">
                @foreach ($videos as $video)
                    <a href="{{ route('videos.show', $video) }}" class="tile" title="{{ $video->caption }}">
                        <video src="{{ $video->url() }}#t=0.1" preload="metadata" muted playsinline loop></video>
                        <span class="tile-play"><x-icon name="play" :size="14" /></span>
                        @if ($video->caption)
                            <span class="tile-cap">{{ $video->caption }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
