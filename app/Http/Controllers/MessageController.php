<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $convs = Conversation::for($me)->whereNotNull('last_message_at')
            ->with(['userOne', 'userTwo', 'latestMessage'])->orderByDesc('last_message_at')->limit(100)->get();
        $unread = Message::whereIn('conversation_id', $convs->pluck('id'))->where('sender_id', '!=', $me->id)->whereNull('read_at')
            ->selectRaw('conversation_id, COUNT(*) c')->groupBy('conversation_id')->pluck('c', 'conversation_id');

        return view('messages.index', ['convs' => $convs, 'unread' => $unread, 'me' => $me]);
    }

    public function show(Request $request, string $username)
    {
        $this->ensureEnabled();
        $me = $request->user();
        $other = User::where('username', $username)->where('is_banned', false)->firstOrFail();
        abort_if($other->id === $me->id, 404);

        [$one, $two] = $me->id < $other->id ? [$me->id, $other->id] : [$other->id, $me->id];
        $conv = Conversation::where(['user_one_id' => $one, 'user_two_id' => $two])->first();
        $messages = $conv ? $conv->messages()->with(['video', 'sender'])->latest('id')->limit(80)->get()->reverse()->values() : collect();
        if ($conv) {
            $conv->messages()->where('sender_id', $other->id)->whereNull('read_at')->update(['read_at' => now()]);
        }

        return view('messages.show', ['other' => $other, 'conv' => $conv, 'messages' => $messages, 'me' => $me]);
    }

    public function send(Request $request, string $username)
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:1000'],
            'video_id' => ['nullable', 'integer', 'exists:videos,id'],
        ]);
        $body = trim((string) ($data['body'] ?? ''));
        abort_if($body === '' && empty($data['video_id']), 422, 'Write a message first.');

        $me = $request->user();
        $other = User::where('username', $username)->where('is_banned', false)->firstOrFail();
        abort_if($other->id === $me->id, 422, 'You cannot message yourself.');

        $conv = Conversation::between($me, $other);
        $message = $conv->messages()->create(['sender_id' => $me->id, 'body' => $body ?: null, 'video_id' => $data['video_id'] ?? null]);
        $conv->update(['last_message_at' => now()]);
        $message->setRelation('sender', $me);

        return response()->json([
            'id' => $message->id,
            'html' => view('messages._bubbles', ['messages' => [$message->load('video')], 'me' => $me])->render(),
            'poll' => route('messages.poll', $conv),
        ]);
    }

    public function poll(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        abort_unless($conversation->includes($me), 403);
        $after = (int) $request->query('after', 0);
        $messages = $conversation->messages()->with(['video', 'sender'])->where('id', '>', $after)->orderBy('id')->limit(100)->get();
        $conversation->messages()->where('sender_id', '!=', $me->id)->whereNull('read_at')->update(['read_at' => now()]);
        $lastMine = $conversation->messages()->where('sender_id', $me->id)->latest('id')->first();

        return response()->json([
            'html' => $messages->isEmpty() ? '' : view('messages._bubbles', ['messages' => $messages, 'me' => $me])->render(),
            'last' => $messages->last()?->id ?? $after,
            'seen' => (bool) $lastMine?->read_at,
        ]);
    }

    private function ensureEnabled(): void
    {
        abort_if(setting('messages_enabled') === '0', 403, 'Messages are turned off.');
    }
}
