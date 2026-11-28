@extends('layouts.admin')

@section('title', '@'.$user->username)

@section('actions')
    <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left" :size="17" /> Users</a>
@endsection

@section('content')
    @php $self = auth()->id() === $user->id; @endphp
    <div class="adm-card">
        <div class="profile-card">
            <x-avatar :user="$user" size="xl" />
            <div class="grow">
                <h2>{{ $user->name }}
                    @if ($user->is_admin)<span class="tag tag-accent">Admin</span>@endif
                    @if ($user->is_banned)<span class="tag tag-bad">Suspended</span>@endif
                </h2>
                <p>{{ '@'.$user->username }} · {{ $user->email }} · joined {{ $user->created_at->format('d M Y') }}</p>
                @if ($user->bio)<p>{{ $user->bio }}</p>@endif
            </div>
        </div>
        <div class="detail-actions">
            <a href="{{ route('profile.show', $user->username) }}" class="btn btn-ghost btn-sm" target="_blank"><x-icon name="user" :size="17" /> View profile</a>
            @unless ($self)
                <form method="POST" action="{{ route('admin.users.ban', $user) }}" data-confirm="{{ $user->is_banned ? 'Restore this account?' : 'Suspend this account? They will be logged out and their videos hidden.' }}">
                    @csrf
                    <button class="btn btn-sm {{ $user->is_banned ? 'btn-ghost' : 'btn-danger' }}"><x-icon name="ban" :size="17" /> {{ $user->is_banned ? 'Restore account' : 'Suspend' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.users.admin', $user) }}" data-confirm="{{ $user->is_admin ? 'Remove admin access?' : 'Give this user full admin access?' }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm"><x-icon name="shield" :size="17" /> {{ $user->is_admin ? 'Remove admin' : 'Make admin' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Delete {{ '@'.$user->username }} and ALL their videos, comments and likes? This cannot be undone.">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm"><x-icon name="trash" :size="17" /> Delete user</button>
                </form>
            @endunless
        </div>
    </div>

    <div class="stats">
        <div class="stat-card"><span>Videos</span><strong>{{ fmt_count($user->videos_count) }}</strong></div>
        <div class="stat-card"><span>Followers</span><strong>{{ fmt_count($user->followers_count) }}</strong></div>
        <div class="stat-card"><span>Following</span><strong>{{ fmt_count($user->following_count) }}</strong></div>
        <div class="stat-card"><span>Likes received</span><strong>{{ fmt_count($user->likes_received) }}</strong></div>
        <div class="stat-card"><span>Views received</span><strong>{{ fmt_count($user->views_received) }}</strong></div>
        <div class="stat-card"><span>Comments written</span><strong>{{ fmt_count($user->comments_count) }}</strong></div>
        <div class="stat-card"><span>Videos liked</span><strong>{{ fmt_count($user->liked_videos_count) }}</strong></div>
        <div class="stat-card"><span>Storage used</span><strong>{{ fmt_bytes($user->storage_used) }}</strong></div>
    </div>

    <div class="adm-card">
        <h2>Videos ({{ $videos->count() }})</h2>
        @include('admin.videos._table', ['videos' => $videos, 'showUser' => false])
    </div>

    <div class="adm-cols">
        <div class="adm-card">
            <h2>Followers ({{ $user->followers_count }})</h2>
            <div class="people">
                @forelse ($followers as $p)
                    <a href="{{ route('admin.users.show', $p) }}" class="person"><x-avatar :user="$p" /> {{ $p->username }}</a>
                @empty
                    <p class="hint">No followers yet.</p>
                @endforelse
            </div>
        </div>
        <div class="adm-card">
            <h2>Following ({{ $user->following_count }})</h2>
            <div class="people">
                @forelse ($following as $p)
                    <a href="{{ route('admin.users.show', $p) }}" class="person"><x-avatar :user="$p" /> {{ $p->username }}</a>
                @empty
                    <p class="hint">Not following anyone.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="adm-card">
        <h2>Comments ({{ $user->comments_count }})</h2>
        <div class="mini-list">
            @forelse ($comments as $c)
                <div class="mini-row">
                    <span class="grow"><strong>{{ $c->body }}</strong><small>on <a href="{{ route('admin.videos.show', $c->video_id) }}">{{ \Illuminate\Support\Str::limit($c->video?->caption ?: 'video #'.$c->video_id, 40) }}</a> · {{ $c->created_at->diffForHumans() }}</small></span>
                    <form method="POST" action="{{ route('comments.destroy', $c) }}" data-confirm="Delete this comment?">
                        @csrf @method('DELETE')
                        <button class="icon-btn" aria-label="Delete comment"><x-icon name="trash" :size="18" /></button>
                    </form>
                </div>
            @empty
                <p class="hint">No comments.</p>
            @endforelse
        </div>
    </div>
@endsection
