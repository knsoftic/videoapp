<div class="live-chat" id="live-chat">
    <div class="live-comments" id="live-comments"></div>
    <div class="live-actions">
        @auth
            <form class="live-form" id="live-form" autocomplete="off">
                <input type="text" name="body" maxlength="200" placeholder="Say something..." aria-label="Comment">
            </form>
        @else
            <a class="live-form live-login" href="{{ route('login') }}">Log in to chat</a>
        @endauth
        <button type="button" class="live-heart" id="live-heart" aria-label="Send hearts"><x-icon name="heart" :size="24" /><b id="live-likes">0</b></button>
        @if ($host)
            <button type="button" class="btn btn-danger btn-sm" id="live-end" hidden>End</button>
        @endif
    </div>
    <div class="live-hearts" id="live-hearts"></div>
</div>
