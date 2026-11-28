<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    public function index(Video $video)
    {
        $page = $video->comments()->with('user')->latest('id')->cursorPaginate(20);

        return response()->json([
            'html' => view('partials.comments', ['comments' => $page->items(), 'video' => $video])->render(),
            'next' => $page->nextCursor() ? route('comments.index', [$video, 'cursor' => $page->nextCursor()->encode()]) : null,
            'count' => $video->comments_count,
        ]);
    }

    public function store(Request $request, Video $video)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:500']]);

        $comment = $video->comments()->create(['user_id' => $request->user()->id, 'body' => trim($data['body'])]);
        DB::table('videos')->where('id', $video->id)->increment('comments_count');
        Activity::notify($video->user_id, $request->user()->id, 'comment', $video->id, $comment->id, Str::limit($comment->body, 120));
        $comment->setRelation('user', $request->user());

        return response()->json([
            'html' => view('partials.comments', ['comments' => [$comment], 'video' => $video])->render(),
            'count' => (int) DB::table('videos')->where('id', $video->id)->value('comments_count'),
        ]);
    }

    public function destroy(Request $request, Comment $comment)
    {
        abort_unless($comment->canDelete($request->user()), 403);

        $videoId = $comment->video_id;
        $comment->delete();
        DB::table('videos')->where('id', $videoId)->where('comments_count', '>', 0)->decrement('comments_count');

        if ($request->expectsJson()) {
            return response()->json(['count' => (int) DB::table('videos')->where('id', $videoId)->value('comments_count')]);
        }

        return back()->with('toast', 'Comment deleted.');
    }
}
