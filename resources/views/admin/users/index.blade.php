@extends('layouts.admin')

@section('title', 'Users')

@section('content')
    <form class="filters" method="GET">
        <label class="search-bar"><x-icon name="search" :size="18" /><input type="search" name="q" value="{{ $q }}" placeholder="Name, username or email"></label>
        <select name="filter" onchange="this.form.submit()" aria-label="Filter">
            <option value="all" @selected($filter === 'all')>All users</option>
            <option value="admins" @selected($filter === 'admins')>Admins</option>
            <option value="banned" @selected($filter === 'banned')>Suspended</option>
        </select>
        <select name="sort" onchange="this.form.submit()" aria-label="Sort">
            <option value="latest" @selected($sort === 'latest')>Newest</option>
            <option value="followers" @selected($sort === 'followers')>Most followers</option>
            <option value="videos" @selected($sort === 'videos')>Most videos</option>
            <option value="likes" @selected($sort === 'likes')>Most likes</option>
        </select>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>User</th><th class="num">Videos</th><th class="num">Followers</th><th class="num">Following</th>
                    <th class="num">Likes</th><th class="num">Views</th><th class="num">Comments</th><th>Joined</th><th>Status</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $u) }}" class="cell-user"><x-avatar :user="$u" size="sm" /><span><strong>{{ $u->name }}</strong><small>{{ '@'.$u->username }} · {{ $u->email }}</small></span></a></td>
                        <td class="num">{{ fmt_count($u->videos_count) }}</td>
                        <td class="num">{{ fmt_count($u->followers_count) }}</td>
                        <td class="num">{{ fmt_count($u->following_count) }}</td>
                        <td class="num">{{ fmt_count($u->likes_received) }}</td>
                        <td class="num">{{ fmt_count($u->views_received) }}</td>
                        <td class="num">{{ fmt_count($u->comments_count) }}</td>
                        <td>{{ $u->created_at->format('d M Y') }}</td>
                        <td>
                            @if ($u->is_admin)<span class="tag tag-accent">Admin</span>@endif
                            @if ($u->is_banned)<span class="tag tag-bad">Suspended</span>@else<span class="tag tag-ok">Active</span>@endif
                        </td>
                        <td><div class="row-actions"><a href="{{ route('admin.users.show', $u) }}" class="btn btn-ghost btn-xs">Open</a></div></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="hint">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links('partials.pagination') }}
@endsection
