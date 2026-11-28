{{-- Bottom sheets used by the feed: comments and share --}}
<div class="sheet-backdrop" id="sheet-backdrop"></div>

<section class="sheet" id="comments-sheet" role="dialog" aria-modal="true" aria-labelledby="comments-title">
    <header class="sheet-head">
        <strong id="comments-title"><span id="comments-count">0</span> <span id="comments-word">comments</span></strong>
        <button type="button" class="icon-btn" data-close-sheet aria-label="Close"><x-icon name="x" :size="22" /></button>
    </header>
    <div class="sheet-body" id="comments-list"></div>
    @auth
        <form class="comment-form" id="comment-form" autocomplete="off">
            <x-avatar :user="auth()->user()" size="sm" />
            <input type="text" name="body" maxlength="500" placeholder="Add a comment..." aria-label="Add a comment" required>
            <button type="submit" class="icon-btn comment-send" aria-label="Post comment"><x-icon name="send" :size="20" /></button>
        </form>
    @else
        <a class="comment-login" href="{{ route('login') }}">Log in to comment</a>
    @endauth
</section>

<section class="sheet sheet-share" id="share-sheet" role="dialog" aria-modal="true" aria-labelledby="share-title">
    <header class="sheet-head">
        <strong id="share-title">Share to</strong>
        <button type="button" class="icon-btn" data-close-sheet aria-label="Close"><x-icon name="x" :size="22" /></button>
    </header>
    @auth
        @php $targets = setting('messages_enabled') !== '0' ? auth()->user()->shareTargets(10) : collect(); @endphp
        @if ($targets->isNotEmpty())
            <div class="send-row" data-video-only>
                @foreach ($targets as $t)
                    <button type="button" data-send-to="{{ route('messages.send', $t->username) }}">
                        <x-avatar :user="$t" size="lg" /><span>{{ $t->username }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    @endauth
    <div class="share-grid">
        <button type="button" data-share="copy"><span class="share-ic" style="background:#52525B"><x-icon name="link" /></span>Copy link</button>
        <button type="button" data-share="whatsapp"><span class="share-ic" style="background:#25D366"><x-icon name="message" /></span>WhatsApp</button>
        <button type="button" data-share="facebook"><span class="share-ic" style="background:#1877F2"><x-icon name="globe" /></span>Facebook</button>
        <button type="button" data-share="x"><span class="share-ic" style="background:#18181B"><x-icon name="at" /></span>X</button>
        <button type="button" data-share="telegram"><span class="share-ic" style="background:#229ED9"><x-icon name="send" /></span>Telegram</button>
        <button type="button" data-share="email"><span class="share-ic" style="background:#EA4335"><x-icon name="mail" /></span>Email</button>
        <button type="button" data-share="more"><span class="share-ic" style="background:#71717A"><x-icon name="more" /></span>More</button>
    </div>
    <div class="share-grid share-create" data-video-only>
        <button type="button" data-share="duet"><span class="share-ic share-ic-ghost"><x-icon name="duet" /></span>Duet</button>
        <button type="button" data-share="stitch"><span class="share-ic share-ic-ghost"><x-icon name="stitch" /></span>Stitch</button>
        <button type="button" data-share="sound"><span class="share-ic share-ic-ghost"><x-icon name="music" /></span>Use sound</button>
    </div>
</section>
