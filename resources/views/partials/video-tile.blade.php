<a href="{{ route('videos.show', $video) }}" class="tile" title="{{ $video->caption }}">
    @if ($video->thumbnailUrl())
        <img src="{{ $video->thumbnailUrl() }}" alt="" loading="lazy">
    @else
        <video src="{{ $video->url() }}#t=0.1" preload="metadata" muted playsinline loop></video>
    @endif
    @if ($video->status === 'processing')
        <span class="tile-badge"><span class="mini-spinner"></span> Processing</span>
    @elseif ($video->is_hidden)
        <span class="tile-badge tile-badge-warn">Hidden by admin</span>
    @endif
    <span class="tile-foot">
        <span class="tile-views"><x-icon name="play" :size="13" /> {{ fmt_count($video->views_count) }}</span>
        @if ($showUser ?? false)
            <span class="tile-user">{{ '@'.$video->user->username }}</span>
        @endif
    </span>
</a>
