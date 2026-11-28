@php $me = auth()->user(); @endphp
@foreach ($videos as $video)
    @php
        $owner = $video->user;
        $isMe = $me && $me->id === $owner->id;
        $isLiked = in_array($video->id, $liked ?? []);
        $isSaved = in_array($video->id, $saved ?? []);
        $isFollowing = in_array($owner->id, $followingIds ?? []);
    @endphp
    <section class="reel" data-id="{{ $video->id }}"
             data-url="{{ route('videos.show', $video) }}"
             data-like-url="{{ route('videos.like', $video) }}"
             data-save-url="{{ route('videos.bookmark', $video) }}"
             data-view-url="{{ route('videos.view', $video) }}"
             data-share-url="{{ route('videos.share', $video) }}"
             data-comments-url="{{ route('comments.index', $video) }}"
             data-comment-post="{{ route('comments.store', $video) }}"
             data-duet-url="{{ route('remix.create', ['duet', $video]) }}"
             data-stitch-url="{{ route('remix.create', ['stitch', $video]) }}"
             @if ($video->sound_id) data-sound-url="{{ route('videos.create', ['sound' => $video->sound_id]) }}" @endif
             @if ($video->status === 'processing' && $isMe) data-status-url="{{ route('videos.status', $video) }}" @endif
             data-title="{{ \Illuminate\Support\Str::limit($video->caption ?: '@'.$owner->username, 80) }}">
        <div class="reel-stage">
            <video class="reel-video" src="{{ $video->url() }}" @if ($video->thumbnailUrl()) poster="{{ $video->thumbnailUrl() }}" @endif
                   playsinline webkit-playsinline loop muted preload="metadata"></video>
            <div class="reel-tap" aria-hidden="true"></div>
            <div class="reel-spinner" aria-hidden="true"></div>
            <div class="reel-play" aria-hidden="true"><span><x-icon name="play" :size="38" /></span></div>
            <div class="reel-shade" aria-hidden="true"></div>

            @if ($video->status === 'processing' && $isMe)
                <div class="reel-processing"><span class="mini-spinner"></span> Optimizing your video. It will go live in a moment.</div>
            @endif

            <div class="reel-corner">
                <button type="button" class="icon-btn icon-btn-glass" data-action="mute" aria-label="Sound on or off">
                    <x-icon name="volume" :size="20" class="i-vol" /><x-icon name="volume-x" :size="20" class="i-mute" />
                </button>
                @if ($isMe || $me?->is_admin)
                    <form method="POST" action="{{ route('videos.destroy', $video) }}" data-confirm="Delete this video? This cannot be undone.">
                        @csrf @method('DELETE')
                        <button type="submit" class="icon-btn icon-btn-glass" aria-label="Delete video"><x-icon name="trash" :size="19" /></button>
                    </form>
                @endif
            </div>

            <div class="reel-info">
                <a class="reel-user" href="{{ route('profile.show', $owner->username) }}">{{ '@'.$owner->username }}</a>
                @if ($video->remix_type && $video->remixOf)
                    <a class="reel-remix" href="{{ route('videos.show', $video->remixOf) }}">
                        {{ $video->remix_type === 'duet' ? 'Duet' : 'Stitch' }} with {{ '@'.$video->remixOf->user->username }}
                    </a>
                @endif
                @if ($video->caption)
                    <p class="reel-caption" data-action="caption">{{ caption_html($video->caption) }}</p>
                @endif
                <div class="reel-time">{{ $video->created_at->diffForHumans() }}</div>
                @if ($video->sound)
                    <a class="reel-sound" href="{{ route('sounds.show', $video->sound) }}">
                        <x-icon name="music" :size="14" /><span class="marquee"><span>{{ $video->sound->label() }}</span></span>
                    </a>
                @endif
            </div>

            <div class="reel-progress"><span></span></div>
        </div>

        <div class="reel-actions">
            <div class="act act-avatar">
                <a href="{{ route('profile.show', $owner->username) }}" aria-label="{{ $owner->name }}'s profile"><x-avatar :user="$owner" /></a>
                @unless ($isMe)
                    <button type="button" class="follow-badge {{ $isFollowing ? 'is-on' : '' }}" data-action="follow"
                            data-url="{{ route('users.follow', $owner) }}" data-user="{{ $owner->id }}" aria-label="Follow {{ $owner->name }}">
                        <x-icon name="plus" :size="14" class="i-plus" /><x-icon name="check" :size="14" class="i-check" />
                    </button>
                @endunless
            </div>
            <button type="button" class="act act-like {{ $isLiked ? 'is-on' : '' }}" data-action="like" aria-label="Like">
                <span class="act-icon"><x-icon name="heart" :size="30" /></span>
                <span class="act-count" data-count="likes" data-n="{{ $video->likes_count }}">{{ fmt_count($video->likes_count) }}</span>
            </button>
            <div class="act act-static" title="Views">
                <span class="act-icon"><x-icon name="eye" :size="28" /></span>
                <span class="act-count" data-count="views" data-n="{{ $video->views_count }}">{{ fmt_count($video->views_count) }}</span>
            </div>
            <button type="button" class="act" data-action="comments" aria-label="Comments">
                <span class="act-icon"><x-icon name="comment" :size="28" /></span>
                <span class="act-count" data-count="comments" data-n="{{ $video->comments_count }}">{{ fmt_count($video->comments_count) }}</span>
            </button>
            <button type="button" class="act act-save {{ $isSaved ? 'is-on' : '' }}" data-action="save" aria-label="Add to favorites">
                <span class="act-icon"><x-icon name="bookmark" :size="28" /></span>
                <span class="act-count" data-count="saves" data-n="{{ $video->bookmarks_count }}">{{ fmt_count($video->bookmarks_count) }}</span>
            </button>
            <button type="button" class="act" data-action="share" aria-label="Share">
                <span class="act-icon"><x-icon name="share" :size="28" /></span>
                <span class="act-count" data-count="shares" data-n="{{ $video->shares_count }}">{{ fmt_count($video->shares_count) }}</span>
            </button>
            @if ($video->sound)
                <a class="sound-disc" href="{{ route('sounds.show', $video->sound) }}" aria-label="Sound: {{ $video->sound->label() }}">
                    @if ($video->sound->user)
                        <x-avatar :user="$video->sound->user" size="sm" />
                    @else
                        <span class="disc-note"><x-icon name="music" :size="15" /></span>
                    @endif
                </a>
            @endif
        </div>
    </section>
@endforeach
