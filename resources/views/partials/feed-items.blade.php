@foreach ($videos as $video)
    @php $owner = $video->user; @endphp
    <section class="reel" data-id="{{ $video->id }}">
        <div class="reel-stage">
            <video class="reel-video" src="{{ $video->url() }}" playsinline webkit-playsinline loop muted preload="metadata"></video>
            <div class="reel-tap" aria-hidden="true"></div>
            <div class="reel-spinner" aria-hidden="true"></div>
            <div class="reel-play" aria-hidden="true"><span><x-icon name="play" :size="38" /></span></div>
            <div class="reel-shade" aria-hidden="true"></div>

            <div class="reel-info">
                <a class="reel-user" href="{{ route('profile.show', $owner->username) }}">{{ '@'.$owner->username }}</a>
                @if ($video->caption)
                    <p class="reel-caption" data-action="caption">{{ $video->caption }}</p>
                @endif
                <div class="reel-time">{{ $video->created_at->diffForHumans() }}</div>
            </div>

            <div class="reel-progress"><span></span></div>
        </div>

        <div class="reel-actions">
            <a class="act act-avatar" href="{{ route('profile.show', $owner->username) }}" aria-label="{{ $owner->name }}'s profile">
                <span class="avatar" style="background: {{ $owner->avatarColor() }}">{{ $owner->initial() }}</span>
            </a>
            <button type="button" class="act" data-action="mute" aria-label="Sound on or off">
                <span class="act-icon"><x-icon name="volume" class="i-vol" /><x-icon name="volume-x" class="i-mute" /></span>
                <span>Sound</span>
            </button>
            <button type="button" class="act" data-action="share" data-url="{{ route('videos.show', $video) }}" aria-label="Share">
                <span class="act-icon"><x-icon name="share" /></span>
                <span>Share</span>
            </button>
            @if (auth()->id() === $video->user_id)
                <form method="POST" action="{{ route('videos.destroy', $video) }}" data-confirm="Delete this video? This cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="act" aria-label="Delete video">
                        <span class="act-icon"><x-icon name="trash" /></span>
                        <span>Delete</span>
                    </button>
                </form>
            @endif
        </div>
    </section>
@endforeach
