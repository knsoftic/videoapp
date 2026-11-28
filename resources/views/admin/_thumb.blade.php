@if ($video->thumbnailUrl())
    <img class="thumb" src="{{ $video->thumbnailUrl() }}" alt="" loading="lazy">
@else
    <video class="thumb" src="{{ $video->url() }}#t=0.1" preload="metadata" muted playsinline></video>
@endif
