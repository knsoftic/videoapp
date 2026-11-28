@extends('layouts.app')

@section('title', '#'.$tag)

@section('content')
    <x-appbar :title="'#'.$tag" :back="route('discover')" />

    <div class="page-wrap">
        <div class="tag-head">
            <span class="tag-icon"><x-icon name="hash" :size="38" /></span>
            <div>
                <h1>#{{ $tag }}</h1>
                <p>{{ fmt_count($videos->count()) }} videos · {{ fmt_count($views) }} views</p>
            </div>
        </div>

        @if ($videos->isEmpty())
            <div class="empty"><p>No videos with #{{ $tag }} yet.</p></div>
        @else
            <div class="grid grid-discover">
                @foreach ($videos as $video)
                    @include('partials.video-tile', ['video' => $video, 'showUser' => true])
                @endforeach
            </div>
        @endif
    </div>
@endsection
