@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="stats">
        <div class="stat-card accent"><x-icon name="users" /><span>Users</span><strong>{{ fmt_count($stats['users']) }}</strong><small>+{{ $stats['users_7d'] }} this week</small></div>
        <div class="stat-card"><x-icon name="video" /><span>Videos</span><strong>{{ fmt_count($stats['videos']) }}</strong><small class="up">+{{ $stats['videos_7d'] }} this week</small></div>
        <div class="stat-card"><x-icon name="eye" /><span>Views</span><strong>{{ fmt_count($stats['views']) }}</strong></div>
        <div class="stat-card"><x-icon name="heart" /><span>Likes</span><strong>{{ fmt_count($stats['likes']) }}</strong></div>
        <div class="stat-card"><x-icon name="comment" /><span>Comments</span><strong>{{ fmt_count($stats['comments']) }}</strong></div>
        <div class="stat-card"><x-icon name="users" /><span>Follows</span><strong>{{ fmt_count($stats['follows']) }}</strong></div>
        <div class="stat-card"><x-icon name="bookmark" /><span>Favorites</span><strong>{{ fmt_count($stats['bookmarks']) }}</strong></div>
        <div class="stat-card"><x-icon name="share" /><span>Shares</span><strong>{{ fmt_count($stats['shares']) }}</strong></div>
        <div class="stat-card"><x-icon name="database" /><span>Video storage</span><strong>{{ fmt_bytes($stats['storage']) }}</strong><small class="up">{{ fmt_bytes($stats['saved']) }} saved by compression ({{ $stats['saved_pct'] }}%)</small></div>
        <div class="stat-card"><x-icon name="zap" /><span>Processing</span><strong>{{ $stats['processing'] }}</strong><small>videos being compressed</small></div>
        <div class="stat-card"><x-icon name="eye-off" /><span>Hidden videos</span><strong>{{ $stats['hidden'] }}</strong></div>
        <div class="stat-card"><x-icon name="ban" /><span>Suspended users</span><strong>{{ $stats['banned'] }}</strong></div>
    </div>

    <div class="adm-card">
        <h2>Last 14 days</h2>
        <div class="chart">
            @foreach ($chart as $day)
                <div class="chart-col" title="{{ $day['label'] }}: {{ $day['uploads'] }} uploads, {{ $day['signups'] }} sign-ups">
                    <div class="chart-bars">
                        <i style="height: {{ $day['uploads'] / $chartMax * 100 }}%"></i>
                        <i class="b" style="height: {{ $day['signups'] / $chartMax * 100 }}%"></i>
                    </div>
                    <small>{{ \Illuminate\Support\Str::before($day['label'], ' ') }}</small>
                </div>
            @endforeach
        </div>
        <div class="chart-legend"><span><i></i>Uploads</span><span><i class="b"></i>Sign-ups</span></div>
    </div>

    <div class="adm-cols">
        <div class="adm-card">
            <h2>Top videos <a href="{{ route('admin.videos.index', ['sort' => 'views_count']) }}">All</a></h2>
            <div class="mini-list">
                @forelse ($topVideos as $video)
                    <a href="{{ route('admin.videos.show', $video) }}" class="mini-row">
                        @include('admin._thumb')
                        <span class="grow"><strong>{{ $video->caption ?: 'No caption' }}</strong><small>{{ '@'.$video->user->username }}</small></span>
                        <span class="num">{{ fmt_count($video->views_count) }} views · {{ fmt_count($video->likes_count) }} likes</span>
                    </a>
                @empty
                    <p class="hint">No videos yet.</p>
                @endforelse
            </div>
        </div>
        <div class="adm-card">
            <h2>Top creators <a href="{{ route('admin.users.index', ['sort' => 'followers']) }}">All</a></h2>
            <div class="mini-list">
                @forelse ($topUsers as $u)
                    <a href="{{ route('admin.users.show', $u) }}" class="mini-row">
                        <x-avatar :user="$u" />
                        <span class="grow"><strong>{{ $u->name }}</strong><small>{{ '@'.$u->username }}</small></span>
                        <span class="num">{{ fmt_count($u->followers_count) }} followers</span>
                    </a>
                @empty
                    <p class="hint">No users yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="adm-card">
        <h2>Latest comments <a href="{{ route('admin.comments.index') }}">All</a></h2>
        <div class="mini-list">
            @forelse ($recentComments as $c)
                <a href="{{ route('admin.videos.show', $c->video_id) }}" class="mini-row">
                    <x-avatar :user="$c->user" size="sm" />
                    <span class="grow"><strong>{{ $c->body }}</strong><small>{{ '@'.$c->user->username }} · {{ $c->created_at->diffForHumans() }}</small></span>
                </a>
            @empty
                <p class="hint">No comments yet.</p>
            @endforelse
        </div>
    </div>
@endsection
