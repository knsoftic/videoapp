@extends('layouts.admin')

@section('title', 'LIVE')

@section('actions')
    <a href="{{ route('admin.settings') }}#live" class="btn btn-ghost btn-sm"><x-icon name="settings" :size="17" /> LIVE settings</a>
@endsection

@section('content')
    @php $mode = setting('live_mode'); @endphp
    <div class="adm-card">
        <h2>Mode</h2>
        <p>
            @if ($mode === 'off') <span class="tag tag-bad">Off</span> Nobody can go LIVE.
            @elseif ($mode === 'p2p') <span class="tag tag-ok">Free (peer-to-peer)</span> Good for small audiences (about 5-10 viewers).
            @else <span class="tag tag-accent">LiveKit Cloud</span> Large audiences through LiveKit.
            @endif
        </p>
    </div>

    <div class="adm-card">
        <h2>On air now ({{ $onAir->count() }})</h2>
        <div class="mini-list">
            @forelse ($onAir as $live)
                <div class="mini-row">
                    <x-avatar :user="$live->user" />
                    <span class="grow"><strong>{{ $live->user->name }} · {{ $live->title ?: 'No title' }}</strong><small>{{ $live->viewerCount() }} watching · {{ fmt_count($live->likes_count) }} likes · started {{ $live->created_at->diffForHumans() }}</small></span>
                    <div class="row-actions">
                        <a href="{{ route('live.show', $live) }}" target="_blank" class="btn btn-ghost btn-xs">Watch</a>
                        <form method="POST" action="{{ route('admin.live.end', $live) }}" data-confirm="End this LIVE for everyone?">@csrf<button class="btn btn-danger btn-xs">End</button></form>
                    </div>
                </div>
            @empty
                <p class="hint">Nobody is live right now.</p>
            @endforelse
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Host</th><th>Title</th><th>Engine</th><th class="num">Peak viewers</th><th class="num">Likes</th><th class="num">Comments</th><th>Started</th><th>Length</th></tr></thead>
            <tbody>
                @forelse ($recent as $live)
                    @php $endAt = $live->ended_at ?? ($live->isOnAir() ? now() : $live->last_ping_at); @endphp
                    <tr>
                        <td><a href="{{ route('admin.users.show', $live->user) }}" class="cell-user"><x-avatar :user="$live->user" size="sm" /> {{ '@'.$live->user->username }}</a></td>
                        <td class="wrap">{{ $live->title ?: '-' }} @if ($live->isOnAir())<span class="tag tag-ok">On air</span>@endif</td>
                        <td>{{ $live->provider === 'p2p' ? 'Free' : 'LiveKit' }}</td>
                        <td class="num">{{ $live->peak_viewers }}</td>
                        <td class="num">{{ fmt_count($live->likes_count) }}</td>
                        <td class="num">{{ fmt_count($live->comments_count) }}</td>
                        <td>{{ $live->created_at->format('d M Y, H:i') }}</td>
                        <td>{{ $endAt ? $live->created_at->diff($endAt)->format('%H:%I:%S') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="hint">No LIVE sessions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
