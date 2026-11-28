@props(['user', 'size' => ''])
@if ($user->avatarUrl())
    <img {{ $attributes->merge(['class' => 'avatar '.($size ? "avatar-$size" : '')]) }} src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" loading="lazy">
@else
    <span {{ $attributes->merge(['class' => 'avatar '.($size ? "avatar-$size" : '')]) }} style="background: {{ $user->avatarColor() }}">{{ $user->initial() }}</span>
@endif
