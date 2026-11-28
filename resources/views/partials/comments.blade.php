@php $me = auth()->user(); @endphp
@foreach ($comments as $comment)
    @php $canDelete = $me && ($me->id === $comment->user_id || $me->id === $video->user_id || $me->is_admin); @endphp
    <div class="comment" data-comment-id="{{ $comment->id }}">
        <a href="{{ route('profile.show', $comment->user->username) }}"><x-avatar :user="$comment->user" size="sm" /></a>
        <div class="comment-main">
            <a class="comment-user" href="{{ route('profile.show', $comment->user->username) }}">
                {{ $comment->user->username }}
                @if ($comment->user_id === $video->user_id)<span class="creator-tag">Creator</span>@endif
            </a>
            <p class="comment-body">{{ caption_html($comment->body) }}</p>
            <div class="comment-meta">
                <span>{{ $comment->created_at->diffForHumans(null, true, true) }}</span>
                @if ($canDelete)
                    <button type="button" data-delete-comment="{{ route('comments.destroy', $comment) }}">Delete</button>
                @endif
            </div>
        </div>
    </div>
@endforeach
