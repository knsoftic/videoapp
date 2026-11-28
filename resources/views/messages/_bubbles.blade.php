@foreach ($messages as $m)
    <div class="bubble-row {{ $m->sender_id === $me->id ? 'mine' : '' }}" data-id="{{ $m->id }}">
        <div class="bubble">
            @if ($m->video)
                <a class="bubble-video" href="{{ route('videos.show', $m->video) }}">
                    @if ($m->video->thumbnailUrl())
                        <img src="{{ $m->video->thumbnailUrl() }}" alt="" loading="lazy">
                    @else
                        <video src="{{ $m->video->url() }}#t=0.1" preload="metadata" muted playsinline></video>
                    @endif
                    <span class="bubble-video-play"><x-icon name="play" :size="22" /></span>
                </a>
            @endif
            @if ($m->body)
                <p>{{ caption_html($m->body) }}</p>
            @endif
            <time>{{ $m->created_at->format('H:i') }}</time>
        </div>
    </div>
@endforeach
