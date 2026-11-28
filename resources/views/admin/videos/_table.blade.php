<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Video</th>
                @if ($showUser ?? true)<th>Creator</th>@endif
                <th>Status</th><th class="num">Size</th><th class="num">Length</th>
                <th class="num">Views</th><th class="num">Likes</th><th class="num">Comments</th><th class="num">Saves</th><th class="num">Shares</th>
                <th>Posted</th><th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($videos as $video)
                @php $before = max($video->original_size, $video->size); @endphp
                <tr>
                    <td class="wrap"><a href="{{ route('admin.videos.show', $video) }}" class="cell-user">@include('admin._thumb')<span>{{ \Illuminate\Support\Str::limit($video->caption ?: 'No caption', 70) }}</span></a></td>
                    @if ($showUser ?? true)
                        <td><a href="{{ route('admin.users.show', $video->user) }}" class="cell-user"><x-avatar :user="$video->user" size="sm" /> {{ '@'.$video->user->username }}</a></td>
                    @endif
                    <td>
                        @if ($video->status === 'processing')<span class="tag tag-warn">Processing</span>@else<span class="tag tag-ok">Live</span>@endif
                        @if ($video->is_hidden)<span class="tag tag-bad">Hidden</span>@endif
                        @if ($video->process_error)<span class="tag" title="{{ $video->process_error }}">Not compressed</span>@endif
                    </td>
                    <td class="num">{{ fmt_bytes($video->size) }}@if ($before > $video->size)<br><span class="saved">-{{ round(($before - $video->size) / $before * 100) }}% ({{ fmt_bytes($before) }})</span>@endif</td>
                    <td class="num">{{ $video->duration ? gmdate($video->duration >= 3600 ? 'H:i:s' : 'i:s', $video->duration) : '-' }}</td>
                    <td class="num">{{ fmt_count($video->views_count) }}</td>
                    <td class="num">{{ fmt_count($video->likes_count) }}</td>
                    <td class="num">{{ fmt_count($video->comments_count) }}</td>
                    <td class="num">{{ fmt_count($video->bookmarks_count) }}</td>
                    <td class="num">{{ fmt_count($video->shares_count) }}</td>
                    <td>{{ $video->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('admin.videos.show', $video) }}" class="btn btn-ghost btn-xs">Open</a>
                            <form method="POST" action="{{ route('admin.videos.hide', $video) }}">
                                @csrf
                                <button class="btn btn-ghost btn-xs">{{ $video->is_hidden ? 'Unhide' : 'Hide' }}</button>
                            </form>
                            <form method="POST" action="{{ route('videos.destroy', $video) }}" data-confirm="Delete this video permanently?">
                                @csrf @method('DELETE') <input type="hidden" name="from" value="admin">
                                <button class="btn btn-danger btn-xs" aria-label="Delete"><x-icon name="trash" :size="15" /></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="12" class="hint">No videos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
