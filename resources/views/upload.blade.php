@extends('layouts.app')

@section('title', 'Upload')
@section('body-class', 'no-nav')

@section('content')
    <x-appbar title="New video" :back="route('home')" close />

    <div class="upload">
        <h1 class="page-title">Upload video</h1>
        <p class="page-sub">Post a vertical video. We compress it automatically so it loads fast and uses less data.</p>

        <form id="upload-form" class="upload-grid" method="POST" action="{{ route('videos.store') }}" enctype="multipart/form-data" data-login="{{ route('login') }}">
            @csrf

            <label class="drop" id="drop" for="video-input">
                <span class="drop-empty">
                    <span class="drop-icon"><x-icon name="upload" :size="30" /></span>
                    <strong>Select a video</strong>
                    <small class="only-mobile">Tap to choose from your phone</small>
                    <small class="only-desktop">Drag &amp; drop here, or click to choose</small>
                    <small>MP4, MOV, WEBM &middot; up to {{ config('scrollix.max_upload_mb') }} MB &middot; auto-compressed</small>
                </span>
                <video id="preview" playsinline muted loop hidden></video>
            </label>
            <input type="file" id="video-input" name="video" class="sr-only" accept="video/mp4,video/quicktime,video/webm,video/*">

            <div class="upload-form">
                <div class="file-meta" id="file-meta" hidden>
                    <span class="file-meta-icon"><x-icon name="video" :size="20" /></span>
                    <span class="file-meta-text"><strong id="file-name"></strong><span id="file-size"></span></span>
                    <button type="button" class="btn btn-ghost btn-sm" id="change-video">Change</button>
                </div>

                <div class="field">
                    <label for="caption">Caption</label>
                    <textarea id="caption" name="caption" class="input" maxlength="500" rows="4"
                              placeholder="Describe your video... #hashtags">{{ old('caption') }}</textarea>
                    <div class="counter"><span id="caption-count">0</span>/500</div>
                </div>

                <div class="alert" id="upload-error" role="alert" @unless ($errors->any()) hidden @endunless>{{ $errors->first() }}</div>

                <div class="upload-bar">
                    <div class="progress"><span id="progress-bar"></span></div>
                    <button type="submit" class="btn btn-primary btn-block" id="post-btn" disabled>
                        <x-icon name="upload" :size="20" /><span id="post-text">Post video</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
