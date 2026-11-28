@extends('layouts.admin')

@section('title', 'Video #'.$video->id)

@section('actions')
    <a href="{{ route('admin.videos.index') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left" :size="17" /> Videos</a>
@endsection

@section('content')
    @php $before = max($video->original_size, $video->size); @endphp
    <div class="video-detail">
        <div>
            <video src="{{ $video->url() }}" @if ($video->thumbnailUrl()) poster="{{ $video->thumbnailUrl() }}" @endif controls playsinline preload="metadata"></video>
        </div>
        <div>
            <div class="adm-card">
                <div class="detail-actions" style="margin-top:0; margin-bottom: 14px">
                    <a href="{{ route('videos.show', $video) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="play" :size="16" /> Open on site</a>
                    <form method="POST" action="{{ route('admin.videos.hide', $video) }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm"><x-icon name="{{ $video->is_hidden ? 'eye' : 'eye-off' }}" :size="17" /> {{ $video->is_hidden ? 'Unhide' : 'Hide from everyone' }}</button>
                    </form>
                    <form method="POST" action="{{ route('videos.destroy', $video) }}" data-confirm="Delete this video permanently?">
                        @csrf @method('DELETE') <input type="hidden" name="from" value="admin">
                        <button class="btn btn-danger btn-sm"><x-icon name="trash" :size="17" /> Delete</button>
                    </form>
                </div>
                <dl class="kv">
                    <dt>Creator</dt><dd><a href="{{ route('admin.users.show', $video->user) }}">{{ '@'.$video->user->username }}</a> ({{ $video->user->name }})</dd>
                    <dt>Caption</dt><dd>{{ $video->caption ?: '-' }}</dd>
                    <dt>Status</dt><dd>{{ $video->status === 'processing' ? 'Processing' : 'Live' }}{{ $video->is_hidden ? ' · Hidden' : '' }}</dd>
                    <dt>File size</dt><dd>{{ fmt_bytes($video->size) }} @if ($before > $video->size)<span class="saved">(was {{ fmt_bytes($before) }}, {{ round(($before - $video->size) / $before * 100) }}% smaller)</span>@endif</dd>
                    <dt>Resolution</dt><dd>{{ $video->width ? $video->width.' × '.$video->height : '-' }}</dd>
                    <dt>Length</dt><dd>{{ $video->duration ? gmdate('i:s', $video->duration) : '-' }}</dd>
                    <dt>Posted</dt><dd>{{ $video->created_at->format('d M Y, H:i') }}</dd>
                    @if ($video->process_error)<dt>Note</dt><dd>{{ $video->process_error }}</dd>@endif
                </dl>
            </div>
            <div class="stats">
                <div class="stat-card"><span>Views</span><strong>{{ fmt_count($video->views_count) }}</strong></div>
                <div class="stat-card"><span>Likes</span><strong>{{ fmt_count($video->likes_count) }}</strong></div>
                <div class="stat-card"><span>Comments</span><strong>{{ fmt_count($video->comments_count) }}</strong></div>
                <div class="stat-card"><span>Saves</span><strong>{{ fmt_count($video->bookmarks_count) }}</strong></div>
                <div class="stat-card"><span>Shares</span><strong>{{ fmt_count($video->shares_count) }}</strong></div>
            </div>
        </div>
    </div>

    <div class="adm-cols">
        <div class="adm-card">
            <h2>Liked by ({{ $video->likes_count }})</h2>
            <div class="people">
                @forelse ($likers as $p)
                    <a href="{{ route('admin.users.show', $p) }}" class="person"><x-avatar :user="$p" /> {{ $p->username }}</a>
                @empty
                    <p class="hint">No likes yet.</p>
                @endforelse
            </div>
        </div>
        <div class="adm-card">
            <h2>Saved by ({{ $video->bookmarks_count }})</h2>
            <div class="people">
                @forelse ($savers as $p)
                    <a href="{{ route('admin.users.show', $p) }}" class="person"><x-avatar :user="$p" /> {{ $p->username }}</a>
                @empty
                    <p class="hint">Nobody saved it yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="adm-card">
        <h2>Comments ({{ $video->comments_count }})</h2>
        <div class="mini-list">
            @forelse ($comments as $c)
                <div class="mini-row">
                    <x-avatar :user="$c->user" size="sm" />
                    <span class="grow"><strong>{{ $c->body }}</strong><small>{{ '@'.$c->user->username }} · {{ $c->created_at->diffForHumans() }}</small></span>
                    <form method="POST" action="{{ route('comments.destroy', $c) }}" data-confirm="Delete this comment?">
                        @csrf @method('DELETE')
                        <button class="icon-btn" aria-label="Delete comment"><x-icon name="trash" :size="18" /></button>
                    </form>
                </div>
            @empty
                <p class="hint">No comments yet.</p>
            @endforelse
        </div>
    </div>
@endsection
