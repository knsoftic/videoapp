@extends('layouts.app')

@section('title', 'Upload')
@section('body-class', 'no-nav')

@section('content')
    @php $liveOn = setting('live_mode') !== 'off'; @endphp
    <x-appbar title="New video" :back="route('home')" close />

    <div class="upload">
        <h1 class="page-title">Create</h1>
        @if ($liveOn)
            <nav class="create-tabs">
                <span class="active"><x-icon name="video" :size="18" /> Upload video</span>
                <a href="{{ route('live.create') }}"><x-icon name="live" :size="18" /> Go LIVE</a>
            </nav>
        @endif

        <form id="upload-form" class="upload-grid" method="POST" action="{{ route('videos.store') }}" enctype="multipart/form-data"
              data-login="{{ route('login') }}" data-sounds="{{ route('sounds.search') }}">
            @csrf

            <div class="upload-media">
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
                <button type="button" class="preview-sound" id="preview-sound" hidden aria-label="Preview with sound">
                    <x-icon name="volume-x" :size="18" class="i-mute" /><x-icon name="volume" :size="18" class="i-vol" />
                </button>
                <audio id="sound-audio" preload="auto" loop></audio>
            </div>
            <input type="file" id="video-input" name="video" class="sr-only" accept="video/mp4,video/quicktime,video/webm,video/*">

            <div class="upload-form">
                <div class="file-meta" id="file-meta" hidden>
                    <span class="file-meta-icon"><x-icon name="video" :size="20" /></span>
                    <span class="file-meta-text"><strong id="file-name"></strong><span id="file-size"></span></span>
                    <button type="button" class="btn btn-ghost btn-sm" id="change-video">Change</button>
                </div>

                {{-- Sound --}}
                <button type="button" class="sound-pick" id="sound-pick">
                    <span class="sound-pick-ic"><x-icon name="music" :size="18" /></span>
                    <span class="sound-pick-text" id="sound-pick-text">{{ $preSound ? $preSound->label() : 'Add sound' }}</span>
                    <span class="sound-pick-x" id="sound-clear" @unless ($preSound) hidden @endunless aria-label="Remove sound"><x-icon name="x" :size="16" /></span>
                </button>
                <input type="hidden" name="sound_id" id="sound-id" value="{{ $preSound?->id }}" data-url="{{ $preSound?->url() }}">

                {{-- Editor (shown once a video is chosen) --}}
                <div class="editor" id="editor" hidden>
                    <div class="editor-block">
                        <div class="editor-label"><x-icon name="sliders" :size="16" /> Filter</div>
                        <div class="filter-row" id="filter-row">
                            @foreach (config('scrollix.filters') as $key => [$label, $css])
                                <button type="button" class="filter-chip {{ $key === 'none' ? 'active' : '' }}" data-filter="{{ $key }}" data-css="{{ $css }}">
                                    <span class="filter-swatch" style="filter: {{ $css }}"></span>{{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="editor-block">
                        <div class="editor-label"><x-icon name="scissors" :size="16" /> Trim <span class="editor-value" id="trim-label"></span></div>
                        <div class="trim">
                            <input type="range" id="trim-start" min="0" max="1" step="0.1" value="0" aria-label="Start">
                            <input type="range" id="trim-end" min="0" max="1" step="0.1" value="1" aria-label="End">
                        </div>
                    </div>

                    <div class="editor-block">
                        <div class="editor-label"><x-icon name="gauge" :size="16" /> Speed</div>
                        <div class="seg" id="speed-row">
                            @foreach (config('scrollix.speeds') as $s)
                                <button type="button" data-speed="{{ $s }}" class="{{ $s == 1 ? 'active' : '' }}">{{ rtrim(rtrim(number_format($s, 2), '0'), '.') }}x</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="editor-block editor-grid">
                        <label class="slider">
                            <span><x-icon name="volume" :size="16" /> Original sound <b id="vol-label">100%</b></span>
                            <input type="range" id="vol" min="0" max="2" step="0.05" value="1">
                        </label>
                        <label class="slider" id="svol-wrap" @unless ($preSound) hidden @endunless>
                            <span><x-icon name="music" :size="16" /> Added sound <b id="svol-label">100%</b></span>
                            <input type="range" id="svol" min="0" max="2" step="0.05" value="1">
                        </label>
                        <label class="check flip-check"><input type="checkbox" id="flip"> <x-icon name="flip" :size="16" /> Mirror video</label>
                    </div>
                </div>

                <input type="hidden" name="filter" id="f-filter" value="none">
                <input type="hidden" name="trim_start" id="f-start" value="0">
                <input type="hidden" name="trim_end" id="f-end" value="0">
                <input type="hidden" name="speed" id="f-speed" value="1">
                <input type="hidden" name="volume" id="f-volume" value="1">
                <input type="hidden" name="sound_volume" id="f-svolume" value="1">
                <input type="hidden" name="flip" id="f-flip" value="0">

                <div class="field">
                    <label for="caption">Caption</label>
                    <textarea id="caption" name="caption" class="input" maxlength="500" rows="3"
                              placeholder="Describe your video... #hashtags @mentions">{{ old('caption') }}</textarea>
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

    {{-- Sound picker --}}
    <div class="sheet-backdrop" id="sheet-backdrop"></div>
    <section class="sheet" id="sound-sheet" role="dialog" aria-modal="true" aria-labelledby="sound-sheet-title">
        <header class="sheet-head">
            <strong id="sound-sheet-title">Sounds</strong>
            <button type="button" class="icon-btn" data-close-sheet aria-label="Close"><x-icon name="x" :size="22" /></button>
        </header>
        <div class="sound-search">
            <label class="search-bar"><x-icon name="search" :size="18" /><input type="search" id="sound-q" placeholder="Search sounds" autocomplete="off"></label>
        </div>
        <div class="sheet-body" id="sound-list"></div>
    </section>

    <script src="{{ asset('js/editor.js') }}?v={{ filemtime(public_path('js/editor.js')) }}" defer></script>
@endsection
