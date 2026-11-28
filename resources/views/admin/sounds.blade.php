@extends('layouts.admin')

@section('title', 'Sounds')

@section('content')
    <div class="adm-cols adm-cols-3">
        <div>
            <form class="filters" method="GET">
                <label class="search-bar"><x-icon name="search" :size="18" /><input type="search" name="q" value="{{ $q }}" placeholder="Search sounds"></label>
            </form>

            <div class="adm-card">
                <h2>Music library ({{ $library->count() }})</h2>
                <div class="mini-list">
                    @forelse ($library as $s)
                        <div class="mini-row">
                            <button type="button" class="icon-btn icon-btn-solid" data-sound-preview="{{ $s->url() }}" aria-label="Play"><x-icon name="play" :size="18" class="i-play" /><x-icon name="pause" :size="18" class="i-pause" /></button>
                            <span class="grow">
                                <strong>{{ $s->title }} @if ($s->is_featured)<span class="tag tag-accent">Featured</span>@endif @unless ($s->is_active)<span class="tag tag-bad">Hidden</span>@endunless</strong>
                                <small>{{ $s->artist ?: 'Unknown artist' }} · {{ $s->duration ? gmdate('i:s', $s->duration) : '-' }} · used {{ fmt_count($s->uses_count) }} times</small>
                            </span>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('admin.sounds.toggle', $s) }}">@csrf<input type="hidden" name="field" value="featured"><button class="btn btn-ghost btn-xs">{{ $s->is_featured ? 'Unfeature' : 'Feature' }}</button></form>
                                <form method="POST" action="{{ route('admin.sounds.toggle', $s) }}">@csrf<input type="hidden" name="field" value="active"><button class="btn btn-ghost btn-xs">{{ $s->is_active ? 'Hide' : 'Show' }}</button></form>
                                <form method="POST" action="{{ route('admin.sounds.destroy', $s) }}" data-confirm="Delete this sound?">@csrf @method('DELETE')<button class="btn btn-danger btn-xs" aria-label="Delete"><x-icon name="trash" :size="15" /></button></form>
                            </div>
                        </div>
                    @empty
                        <p class="hint">No library sounds yet. Upload music you have the rights to use (royalty-free or your own).</p>
                    @endforelse
                </div>
            </div>

            <div class="adm-card">
                <h2>Original sounds from videos</h2>
                <div class="mini-list">
                    @forelse ($originals as $s)
                        <div class="mini-row">
                            <button type="button" class="icon-btn icon-btn-solid" data-sound-preview="{{ $s->url() }}" aria-label="Play"><x-icon name="play" :size="18" class="i-play" /><x-icon name="pause" :size="18" class="i-pause" /></button>
                            <span class="grow"><strong>{{ $s->title }} @unless ($s->is_active)<span class="tag tag-bad">Hidden</span>@endunless</strong><small>{{ $s->user ? '@'.$s->user->username : '' }} · used {{ fmt_count($s->uses_count) }} times</small></span>
                            <div class="row-actions">
                                <a href="{{ route('sounds.show', $s) }}" target="_blank" class="btn btn-ghost btn-xs">Open</a>
                                <form method="POST" action="{{ route('admin.sounds.toggle', $s) }}">@csrf<input type="hidden" name="field" value="active"><button class="btn btn-ghost btn-xs">{{ $s->is_active ? 'Hide' : 'Show' }}</button></form>
                            </div>
                        </div>
                    @empty
                        <p class="hint">Videos with audio automatically create an "Original sound" others can reuse.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="adm-card">
            <h2>Add music</h2>
            <form method="POST" action="{{ route('admin.sounds.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="field"><label for="title">Title</label><input id="title" name="title" class="input" maxlength="120" required></div>
                <div class="field"><label for="artist">Artist</label><input id="artist" name="artist" class="input" maxlength="120"></div>
                <div class="field"><label for="audio">Audio file (MP3, M4A, WAV, OGG · max 20 MB)</label><input id="audio" name="audio" type="file" class="input" accept="audio/*" required style="padding-top:13px"></div>
                <label class="check"><input type="checkbox" name="is_featured" value="1"> Show at the top (featured)</label>
                <button class="btn btn-primary btn-block">Upload sound</button>
                <p class="hint" style="margin-top:10px">Only upload music you are allowed to use. Copyrighted songs can get your site and the app taken down.</p>
            </form>
        </div>
    </div>
@endsection

