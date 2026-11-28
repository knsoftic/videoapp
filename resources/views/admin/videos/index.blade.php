@extends('layouts.admin')

@section('title', 'Videos')

@section('content')
    <form class="filters" method="GET">
        <label class="search-bar"><x-icon name="search" :size="18" /><input type="search" name="q" value="{{ $q }}" placeholder="Caption or creator"></label>
        <select name="filter" onchange="this.form.submit()" aria-label="Filter">
            <option value="all" @selected($filter === 'all')>All videos</option>
            <option value="processing" @selected($filter === 'processing')>Processing</option>
            <option value="hidden" @selected($filter === 'hidden')>Hidden</option>
            <option value="errors" @selected($filter === 'errors')>Not compressed</option>
        </select>
        <select name="sort" onchange="this.form.submit()" aria-label="Sort">
            <option value="latest" @selected($sort === 'latest')>Newest</option>
            <option value="views_count" @selected($sort === 'views_count')>Most viewed</option>
            <option value="likes_count" @selected($sort === 'likes_count')>Most liked</option>
            <option value="comments_count" @selected($sort === 'comments_count')>Most comments</option>
            <option value="size" @selected($sort === 'size')>Largest files</option>
        </select>
    </form>

    @include('admin.videos._table', ['videos' => $videos])
    {{ $videos->links('partials.pagination') }}
@endsection
