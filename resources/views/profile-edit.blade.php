@extends('layouts.app')

@section('title', 'Edit profile')
@section('body-class', 'no-nav')

@section('content')
    <x-appbar title="Edit profile" :back="route('me')" />

    <div class="narrow-page">
        <h1 class="page-title">Edit profile</h1>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card-form" novalidate>
            @csrf
            <div class="avatar-edit">
                <label class="avatar-pick" for="avatar">
                    <x-avatar :user="$user" size="xl" id="avatar-preview" />
                    <span class="avatar-pick-badge"><x-icon name="edit" :size="16" /></span>
                </label>
                <input type="file" id="avatar" name="avatar" accept="image/*" class="sr-only">
                <div>
                    <label for="avatar" class="btn btn-ghost btn-sm">Change photo</label>
                    @if ($user->avatar_path)
                        <label class="check"><input type="checkbox" name="remove_avatar" value="1"> Remove photo</label>
                    @endif
                </div>
            </div>
            @error('avatar') <div class="error">{{ $message }}</div> @enderror

            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" class="input @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" maxlength="60" required>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="username">Username</label>
                <div class="input-wrap">
                    <span class="input-at">@</span>
                    <input id="username" name="username" class="input input-has-at @error('username') is-invalid @enderror" value="{{ old('username', $user->username) }}" maxlength="30" autocapitalize="off" spellcheck="false" required>
                </div>
                @error('username') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="bio">Bio</label>
                <textarea id="bio" name="bio" class="input" maxlength="160" rows="3" placeholder="Tell people about yourself">{{ old('bio', $user->bio) }}</textarea>
                @error('bio') <div class="error">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn btn-primary btn-block">Save</button>
        </form>
    </div>
@endsection
