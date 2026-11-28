<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Live;
use App\Support\LiveKit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Live streaming. Two engines, chosen by the admin (Settings -> Live):
 *  - p2p: free, browser to browser (WebRTC), signalling through this app, small audiences
 *  - livekit: LiveKit Cloud media server, any audience size
 */
class LiveController extends Controller
{
    public function index()
    {
        return view('live.index', ['lives' => Live::onAir()->with('user')->latest('id')->get(), 'mode' => $this->mode()]);
    }

    public function create(Request $request)
    {
        $mode = $this->mode();
        $current = Live::onAir()->where('user_id', $request->user()->id)->first();

        return view('live.host', ['live' => $current, 'mode' => $mode, 'ready' => $mode === 'p2p' || ($mode === 'livekit' && LiveKit::configured())]);
    }

    public function store(Request $request)
    {
        $mode = $this->mode();
        abort_if($mode === 'off', 403, 'Live is turned off.');
        abort_if($mode === 'livekit' && ! LiveKit::configured(), 422, 'LiveKit keys are missing in Admin > Settings.');
        $data = $request->validate(['title' => ['nullable', 'string', 'max:120']]);
        $me = $request->user();

        Live::where('user_id', $me->id)->where('status', 'live')->get()->each->end();
        $live = Live::create([
            'user_id' => $me->id,
            'title' => $data['title'] ?? null,
            'provider' => $mode,
            'room' => 'r'.Str::lower(Str::random(24)),
            'status' => 'live',
            'last_ping_at' => now(),
        ]);

        // Tell followers (shows in their Inbox)
        $me->followers()->limit(500)->pluck('users.id')->each(
            fn ($id) => Activity::notify($id, $me->id, 'live', null, null, $live->title ?: 'is LIVE now')
        );

        return response()->json($this->clientConfig($live, true));
    }

    public function show(Request $request, Live $live)
    {
        $live->load('user');
        if ($request->user()?->id === $live->user_id && $live->isOnAir()) {
            return view('live.host', ['live' => $live, 'mode' => $live->provider, 'ready' => true]);
        }

        return view('live.watch', ['live' => $live, 'cfg' => $this->clientConfig($live, false)]);
    }

    /** Host token / config for resuming after a page reload */
    public function resume(Request $request, Live $live)
    {
        abort_unless($request->user()->id === $live->user_id && $live->isOnAir(), 403);

        return response()->json($this->clientConfig($live, true));
    }

    public function token(Request $request, Live $live)
    {
        abort_unless($live->provider === 'livekit' && LiveKit::configured(), 404);
        $user = $request->user();
        $identity = $user ? 'u'.$user->id.'-'.Str::random(4) : 'g-'.Str::random(10);

        return response()->json(['url' => setting('livekit_url'), 'token' => LiveKit::token($identity, $user?->name ?? 'Guest', $live->room, false)]);
    }

    public function poll(Request $request, Live $live)
    {
        $peer = substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->query('peer')), 0, 40);
        $isHost = $request->query('role') === 'host' && $request->user()?->id === $live->user_id;

        if ($live->status === 'live') {
            if ($isHost) {
                DB::table('lives')->where('id', $live->id)->update(['last_ping_at' => now()]);
                $live->last_ping_at = now();
            } elseif ($peer !== '') {
                DB::table('live_viewers')->upsert(
                    [['live_id' => $live->id, 'peer' => $peer, 'user_id' => $request->user()?->id, 'last_seen_at' => now()]],
                    ['live_id', 'peer'], ['last_seen_at', 'user_id']
                );
            }
        }

        $viewers = $live->viewerCount();
        if ($viewers > $live->peak_viewers) {
            DB::table('lives')->where('id', $live->id)->update(['peak_viewers' => $viewers]);
        }

        $signals = [];
        if ($live->provider === 'p2p' && ($isHost || $peer !== '')) {
            $signals = DB::table('live_signals')->where('live_id', $live->id)->where('to_peer', $isHost ? 'host' : $peer)
                ->where('id', '>', (int) $request->query('after_signal', 0))->orderBy('id')->limit(100)
                ->get(['id', 'from_peer', 'type', 'payload']);
        }

        $afterComment = (int) $request->query('after_comment', 0);
        $comments = DB::table('live_comments')->join('users', 'users.id', '=', 'live_comments.user_id')
            ->where('live_id', $live->id)->where('live_comments.id', '>', $afterComment)
            ->orderByDesc('live_comments.id')->limit(30)
            ->get(['live_comments.id', 'live_comments.body', 'users.username'])->reverse()->values();

        if (random_int(1, 20) === 1) {
            DB::table('live_signals')->where('live_id', $live->id)->where('created_at', '<', now()->subMinutes(3))->delete();
        }

        return response()->json([
            'on_air' => $live->isOnAir(),
            'viewers' => $viewers,
            'likes' => (int) DB::table('lives')->where('id', $live->id)->value('likes_count'),
            'signals' => $signals,
            'comments' => $comments,
        ]);
    }

    public function signal(Request $request, Live $live)
    {
        $data = $request->validate([
            'from' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'to' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'type' => ['required', 'in:join,offer,answer,candidate,leave'],
            'payload' => ['nullable', 'string', 'max:60000'],
        ]);
        abort_if($data['from'] === 'host' && $request->user()?->id !== $live->user_id, 403);
        abort_unless($live->status === 'live', 410);

        DB::table('live_signals')->insert([
            'live_id' => $live->id, 'from_peer' => $data['from'], 'to_peer' => $data['to'],
            'type' => $data['type'], 'payload' => $data['payload'] ?? null, 'created_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function comment(Request $request, Live $live)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:200']]);
        abort_unless($live->status === 'live', 410);
        DB::table('live_comments')->insert(['live_id' => $live->id, 'user_id' => $request->user()->id, 'body' => trim($data['body']), 'created_at' => now()]);
        DB::table('lives')->where('id', $live->id)->increment('comments_count');

        return response()->json(['ok' => true]);
    }

    public function like(Request $request, Live $live)
    {
        $n = max(1, min(20, (int) $request->input('count', 1)));
        DB::table('lives')->where('id', $live->id)->increment('likes_count', $n);

        return response()->json(['likes' => (int) DB::table('lives')->where('id', $live->id)->value('likes_count')]);
    }

    public function end(Request $request, Live $live)
    {
        abort_unless($request->user()->id === $live->user_id || $request->user()->is_admin, 403);
        $live->end();

        return $request->expectsJson()
            ? response()->json(['ended' => true])
            : back()->with('toast', 'LIVE ended.');
    }

    private function mode(): string
    {
        $mode = (string) setting('live_mode');

        return in_array($mode, ['off', 'p2p', 'livekit'], true) ? $mode : 'off';
    }

    private function clientConfig(Live $live, bool $host): array
    {
        $user = request()->user();
        $cfg = [
            'id' => $live->id,
            'provider' => $live->provider,
            'url' => route('live.show', $live),
            'poll' => route('live.poll', $live),
            'signal' => route('live.signal', $live),
            'comment' => route('live.comment', $live),
            'like' => route('live.like', $live),
            'end' => route('live.end', $live),
            'token_url' => route('live.token', $live),
            'ice' => LiveKit::iceServers(),
        ];
        if ($host && $live->provider === 'livekit' && LiveKit::configured()) {
            $cfg['livekit'] = ['url' => setting('livekit_url'), 'token' => LiveKit::token('host-'.$user->id, $user->name, $live->room, true)];
        }

        return $cfg;
    }
}
