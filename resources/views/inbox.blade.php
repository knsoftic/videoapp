@extends('layouts.app')

@section('title', 'Inbox')

@section('content')
    <x-appbar title="Inbox" />

    <div class="narrow-page">
        <h1 class="page-title">Inbox</h1>
        @if (setting('messages_enabled') !== '0')
            @php $unreadMsgs = auth()->user()->unreadMessages(); @endphp
            <nav class="tabs-line tabs-left inbox-tabs">
                <a href="{{ route('inbox') }}" class="tab active">Activity</a>
                <a href="{{ route('messages.index') }}" class="tab">Messages @if ($unreadMsgs)<span class="side-badge">{{ $unreadMsgs }}</span>@endif</a>
            </nav>
        @endif

        @forelse ($items as $item)
            @php $actor = $item->actor; @endphp
            <div class="notice {{ in_array($item->id, $unreadIds) ? 'is-unread' : '' }}">
                <a href="{{ route('profile.show', $actor->username) }}"><x-avatar :user="$actor" /></a>
                <div class="notice-text">
                    <a href="{{ route('profile.show', $actor->username) }}" class="notice-user">{{ $actor->username }}</a>
                    @if ($item->type === 'like')
                        liked your video.
                    @elseif ($item->type === 'comment')
                        commented: <span class="notice-quote">{{ $item->body }}</span>
                    @elseif ($item->type === 'follow')
                        started following you.
                    @elseif ($item->type === 'live')
                        is <a href="{{ route('live.index') }}" class="live-inline">LIVE</a>: <span class="notice-quote">{{ $item->body }}</span>
                    @endif
                    <small>{{ $item->updated_at->diffForHumans(null, true, true) }}</small>
                </div>
                @if ($item->type === 'follow')
                    @php $isFollowing = in_array($actor->id, $followingIds); @endphp
                    <button type="button" class="btn btn-sm btn-follow {{ $isFollowing ? 'is-on' : '' }}" data-action="follow-btn"
                            data-url="{{ route('users.follow', $actor) }}" data-user="{{ $actor->id }}">
                        <span class="when-off">Follow back</span><span class="when-on">Friends</span>
                    </button>
                @elseif ($item->video)
                    <a href="{{ route('videos.show', $item->video) }}" class="notice-thumb">
                        @if ($item->video->thumbnailUrl())
                            <img src="{{ $item->video->thumbnailUrl() }}" alt="" loading="lazy">
                        @else
                            <video src="{{ $item->video->url() }}#t=0.1" preload="metadata" muted playsinline></video>
                        @endif
                    </a>
                @endif
            </div>
        @empty
            <div class="empty">
                <div class="empty-icon"><x-icon name="bell" :size="34" /></div>
                <h2>No notifications yet</h2>
                <p>Likes, comments and new followers will show up here.</p>
            </div>
        @endforelse
    </div>
@endsection
