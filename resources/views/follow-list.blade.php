@extends('layouts.app')

@section('title', ucfirst($type).' · @'.$user->username)

@section('content')
    <x-appbar :title="'@'.$user->username" :back="route('profile.show', $user->username)" />

    <div class="narrow-page">
        <nav class="tabs-line tabs-left">
            <a href="{{ route('profile.following', $user->username) }}" class="tab {{ $type === 'following' ? 'active' : '' }}">Following</a>
            <a href="{{ route('profile.followers', $user->username) }}" class="tab {{ $type === 'followers' ? 'active' : '' }}">Followers</a>
        </nav>

        @forelse ($people as $person)
            @include('partials.user-row', ['person' => $person])
        @empty
            <div class="empty">
                <div class="empty-icon"><x-icon name="users" :size="34" /></div>
                <h2>{{ $type === 'followers' ? 'No followers yet' : 'Not following anyone yet' }}</h2>
            </div>
        @endforelse

        {{ $people->links('partials.pagination') }}
    </div>
@endsection
