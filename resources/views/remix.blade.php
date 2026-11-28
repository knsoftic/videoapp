@extends('layouts.app')

@section('title', ($type === 'duet' ? 'Duet' : 'Stitch').' with @'.$video->user->username)
@section('body-class', 'no-nav page-remix')

@section('content')
    <x-appbar :title="($type === 'duet' ? 'Duet' : 'Stitch').' with @'.$video->user->username" :back="route('videos.show', $video)" close />

    <div class="remix" id="remix" data-type="{{ $type }}" data-max="{{ $type === 'duet' ? max(3, min(60, $video->duration ?: 60)) : 60 }}">
        <h1 class="page-title">{{ $type === 'duet' ? 'Duet' : 'Stitch' }} with {{ '@'.$video->user->username }}</h1>
        <p class="page-sub">
            @if ($type === 'duet')
                Record yourself next to this video. Both play side by side.
            @else
                Pick up to 5 seconds of this video, then record your part. They play one after the other.
            @endif
        </p>

        <div class="remix-stage {{ $type }}">
            <div class="remix-pane">
                <video id="orig" src="{{ $video->url() }}" @if ($video->thumbnailUrl()) poster="{{ $video->thumbnailUrl() }}" @endif playsinline preload="auto"></video>
                <span class="remix-tag">{{ '@'.$video->user->username }}</span>
            </div>
            <div class="remix-pane remix-cam">
                <video id="cam" playsinline muted autoplay></video>
                <video id="take" playsinline controls hidden></video>
                <div class="remix-cam-msg" id="cam-msg">
                    <x-icon name="camera" :size="34" />
                    <span>Allow camera &amp; microphone to record</span>
                    <button type="button" class="btn btn-primary btn-sm" id="cam-start">Turn on camera</button>
                </div>
                <span class="rec-dot" id="rec-dot" hidden>REC <b id="rec-time">0:00</b></span>
            </div>
        </div>

        @if ($type === 'stitch')
            <div class="editor-block stitch-pick">
                <div class="editor-label"><x-icon name="scissors" :size="16" /> Part of the video to use <span class="editor-value" id="stitch-label"></span></div>
                <input type="range" id="stitch-start" min="0" max="{{ max(0, ($video->duration ?: 5) - 1) }}" step="0.1" value="0" aria-label="Start of the clip">
                <div class="seg" id="stitch-len">
                    @foreach ([2, 3, 4, 5] as $s)
                        <button type="button" data-len="{{ $s }}" class="{{ $s === 5 ? 'active' : '' }}">{{ $s }}s</button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="remix-controls">
            <button type="button" class="rec-btn" id="rec-btn" disabled aria-label="Record"><span></span></button>
            <label class="btn btn-ghost btn-sm" for="remix-file"><x-icon name="upload" :size="17" /> Or choose a video</label>
        </div>

        <form id="remix-form" class="remix-post" method="POST" action="{{ route('videos.store') }}" enctype="multipart/form-data" hidden>
            @csrf
            <input type="file" id="remix-file" name="video" class="sr-only" accept="video/*">
            <input type="hidden" name="remix_type" value="{{ $type }}">
            <input type="hidden" name="remix_of_id" value="{{ $video->id }}">
            <input type="hidden" name="stitch_start" id="f-stitch-start" value="0">
            <input type="hidden" name="stitch_len" id="f-stitch-len" value="5">
            <div class="field">
                <label for="caption">Caption</label>
                <textarea id="caption" name="caption" class="input" maxlength="500" rows="2" placeholder="Say something... #duet">{{ $type === 'duet' ? '#duet ' : '#stitch ' }}</textarea>
            </div>
            <div class="alert" id="upload-error" role="alert" hidden></div>
            <div class="progress"><span id="progress-bar"></span></div>
            <div class="remix-post-actions">
                <button type="button" class="btn btn-ghost" id="retake"><x-icon name="refresh" :size="18" /> Retake</button>
                <button type="submit" class="btn btn-primary" id="post-btn"><x-icon name="upload" :size="18" /><span id="post-text">Post</span></button>
            </div>
        </form>
    </div>

    <script src="{{ asset('js/remix.js') }}?v={{ filemtime(public_path('js/remix.js')) }}" defer></script>
@endsection
