@extends('layouts.app')

@section('title', $user->name.' (@'.$user->username.')')

@section('content')
    <x-appbar :title="'@'.$user->username" :back="$own ? null : route('home')">
        @if ($own)
            <a href="{{ route('profile.edit') }}" class="icon-btn" aria-label="Edit profile"><x-icon name="settings" :size="22" /></a>
        @endif
    </x-appbar>

    <div class="profile">
        <div class="profile-head">
            <x-avatar :user="$user" size="xl" />
            <div class="profile-info">
                @php $onAir = \App\Models\Live::onAir()->where('user_id', $user->id)->latest('id')->first(); @endphp
                @if ($onAir)
                    <a href="{{ route('live.show', $onAir) }}" class="live-pill live-pill-link">LIVE now</a>
                @endif
                <h1>{{ $user->username }}</h1>
                <div class="profile-name">{{ $user->name }}</div>

                <div class="profile-stats">
                    <a class="stat" href="{{ route('profile.following', $user->username) }}"><strong>{{ fmt_count($user->following_count) }}</strong><span>Following</span></a>
                    <a class="stat" href="{{ route('profile.followers', $user->username) }}"><strong data-followers-count>{{ fmt_count($user->followers_count) }}</strong><span>Followers</span></a>
                    <div class="stat"><strong>{{ fmt_count($likes) }}</strong><span>Likes</span></div>
                </div>

                <div class="profile-actions">
                    @if ($own)
                        <a href="{{ route('profile.edit') }}" class="btn btn-ghost btn-sm"><x-icon name="edit" :size="17" /> Edit profile</a>
                        @if ($user->is_admin)
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm"><x-icon name="shield" :size="17" /> Admin</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm" aria-label="Log out"><x-icon name="logout" :size="17" /></button>
                        </form>
                    @else
                        <button type="button" class="btn btn-sm btn-follow {{ $isFollowing ? 'is-on' : '' }}" data-action="follow-btn"
                                data-url="{{ route('users.follow', $user) }}" data-user="{{ $user->id }}">
                            <span class="when-off">Follow</span><span class="when-on">Following</span>
                        </button>
                        @if (setting('messages_enabled') !== '0')
                            <a href="{{ auth()->check() ? route('messages.show', $user->username) : route('login') }}" class="btn btn-ghost btn-sm"><x-icon name="message" :size="17" /> Message</a>
                        @endif
                    @endif
                    <button type="button" class="btn btn-ghost btn-sm" data-share-link="{{ route('profile.show', $user->username) }}" data-share-title="{{ $user->name }}" aria-label="Share profile"><x-icon name="share" :size="17" /></button>
                </div>

                @if ($user->bio)
                    <p class="profile-bio">{{ caption_html($user->bio) }}</p>
                @endif
            </div>
        </div>

        <nav class="tabs-line">
            <a href="{{ route('profile.show', $user->username) }}" class="tab {{ $tab === 'videos' ? 'active' : '' }}"><x-icon name="grid" :size="18" /> <span>Videos</span> <small>{{ $videoCount }}</small></a>
            @if ($own)
                <a href="{{ route('profile.show', [$user->username, 'tab' => 'favorites']) }}" class="tab {{ $tab === 'favorites' ? 'active' : '' }}"><x-icon name="bookmark" :size="18" /> <span>Favorites</span></a>
                <a href="{{ route('profile.show', [$user->username, 'tab' => 'liked']) }}" class="tab {{ $tab === 'liked' ? 'active' : '' }}"><x-icon name="heart" :size="18" /> <span>Liked</span></a>
            @endif
        </nav>

        @if ($videos->isEmpty())
            <div class="empty">
                @if ($tab === 'favorites')
                    <div class="empty-icon"><x-icon name="bookmark" :size="34" /></div>
                    <h2>No favorites yet</h2><p>Tap the bookmark on any video to save it here.</p>
                @elseif ($tab === 'liked')
                    <div class="empty-icon"><x-icon name="heart" :size="34" /></div>
                    <h2>No liked videos</h2><p>Videos you like show up here.</p>
                @else
                    <div class="empty-icon"><x-icon name="video" :size="34" /></div>
                    <h2>{{ $own ? 'Upload your first video' : 'No videos yet' }}</h2>
                    <p>{{ $own ? 'Your videos will show up here.' : $user->name.' has not posted anything yet.' }}</p>
                    @if ($own)
                        <a href="{{ route('videos.create') }}" class="btn btn-primary"><x-icon name="plus" :size="20" /> Upload video</a>
                    @endif
                @endif
            </div>
        @else
            <div class="grid">
                @foreach ($videos as $video)
                    @include('partials.video-tile', ['video' => $video, 'showUser' => $tab !== 'videos'])
                @endforeach
            </div>
        @endif
    </div>
    @include('partials.sheets')
@endsection
