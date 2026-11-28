@extends('layouts.app')

@section('title', $other->name)
@section('body-class', 'no-nav page-chat')

@section('content')
    <div class="chat"
         data-send="{{ route('messages.send', $other->username) }}"
         data-poll="{{ $conv ? route('messages.poll', $conv) : '' }}"
         data-last="{{ $messages->last()?->id ?? 0 }}">
        <header class="chat-head">
            <a href="{{ route('messages.index') }}" class="icon-btn" aria-label="Back"><x-icon name="arrow-left" /></a>
            <a href="{{ route('profile.show', $other->username) }}" class="chat-who">
                <x-avatar :user="$other" size="sm" />
                <span><strong>{{ $other->name }}</strong><small>{{ '@'.$other->username }}</small></span>
            </a>
        </header>

        <div class="chat-body" id="chat-body">
            @if ($messages->isEmpty())
                <div class="chat-intro">
                    <x-avatar :user="$other" size="xl" />
                    <strong>{{ $other->name }}</strong>
                    <small>Say hi to {{ '@'.$other->username }}</small>
                </div>
            @endif
            @include('messages._bubbles', ['messages' => $messages, 'me' => $me])
        </div>
        <div class="chat-seen" id="chat-seen" hidden>Seen</div>

        <form class="chat-form" id="chat-form" autocomplete="off">
            <input type="text" name="body" maxlength="1000" placeholder="Message..." aria-label="Message" required>
            <button type="submit" class="icon-btn chat-send" aria-label="Send"><x-icon name="send" :size="20" /></button>
        </form>
    </div>
@endsection
