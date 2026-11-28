@php $isMe = auth()->id() === $person->id; $isFollowing = in_array($person->id, $followingIds ?? []); @endphp
<div class="user-row">
    <a href="{{ route('profile.show', $person->username) }}" class="user-row-main">
        <x-avatar :user="$person" />
        <span class="user-row-text">
            <strong>{{ $person->username }}</strong>
            <small>{{ $person->name }}@isset($person->followers_count) · {{ fmt_count($person->followers_count) }} followers @endisset</small>
        </span>
    </a>
    @unless ($isMe)
        <button type="button" class="btn btn-sm btn-follow {{ $isFollowing ? 'is-on' : '' }}" data-action="follow-btn"
                data-url="{{ route('users.follow', $person) }}" data-user="{{ $person->id }}">
            <span class="when-off">Follow</span><span class="when-on">Following</span>
        </button>
    @endunless
</div>
