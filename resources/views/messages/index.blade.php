@extends('layouts.app')

@section('title', 'Messages')

@section('content')
    <x-appbar title="Messages" :back="route('inbox')" />

    <div class="narrow-page">
        <nav class="tabs-line tabs-left inbox-tabs">
            <a href="{{ route('inbox') }}" class="tab">Activity</a>
            <a href="{{ route('messages.index') }}" class="tab active">Messages</a>
        </nav>

        @forelse ($convs as $c)
            @php $other = $c->other($me); $last = $c->latestMessage; $n = $unread[$c->id] ?? 0; @endphp
            <a href="{{ route('messages.show', $other->username) }}" class="chat-row {{ $n ? 'is-unread' : '' }}">
                <x-avatar :user="$other" />
                <span class="chat-row-text">
                    <strong>{{ $other->name }}</strong>
                    <small>
                        @if ($last)
                            {{ $last->sender_id === $me->id ? 'You: ' : '' }}{{ $last->body ? \Illuminate\Support\Str::limit($last->body, 60) : 'Shared a video' }}
                        @endif
                    </small>
                </span>
                <span class="chat-row-meta">
                    <small>{{ $c->last_message_at?->diffForHumans(null, true, true) }}</small>
                    @if ($n)<span class="side-badge">{{ $n }}</span>@endif
                </span>
            </a>
        @empty
            <div class="empty">
                <div class="empty-icon"><x-icon name="message" :size="34" /></div>
                <h2>No messages yet</h2>
                <p>Open someone's profile and tap Message to start a chat.</p>
            </div>
        @endforelse
    </div>
@endsection
