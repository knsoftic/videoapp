@extends('layouts.admin')

@section('title', 'Comments')

@section('content')
    <form class="filters" method="GET">
        <label class="search-bar"><x-icon name="search" :size="18" /><input type="search" name="q" value="{{ $q }}" placeholder="Search comments or username"></label>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>User</th><th>Comment</th><th>Video</th><th>Date</th><th></th></tr></thead>
            <tbody>
                @forelse ($comments as $c)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $c->user) }}" class="cell-user"><x-avatar :user="$c->user" size="sm" /> {{ '@'.$c->user->username }}</a></td>
                        <td class="wrap">{{ $c->body }}</td>
                        <td>@if ($c->video)<a href="{{ route('admin.videos.show', $c->video) }}" class="cell-user">@include('admin._thumb', ['video' => $c->video])</a>@endif</td>
                        <td>{{ $c->created_at->format('d M Y, H:i') }}</td>
                        <td>
                            <form method="POST" action="{{ route('comments.destroy', $c) }}" data-confirm="Delete this comment?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-xs"><x-icon name="trash" :size="15" /> Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="hint">No comments.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $comments->links('partials.pagination') }}
@endsection
