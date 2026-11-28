<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InteractionController extends Controller
{
    public function like(Request $request, Video $video)
    {
        return $this->toggle('likes', $request->user(), $video, 'likes_count', 'liked', 'like');
    }

    public function bookmark(Request $request, Video $video)
    {
        return $this->toggle('bookmarks', $request->user(), $video, 'bookmarks_count', 'saved', null);
    }

    /** Counted once per visitor session */
    public function view(Request $request, Video $video)
    {
        $seen = $request->session()->get('seen_videos', []);
        if (! in_array($video->id, $seen, true)) {
            DB::table('videos')->where('id', $video->id)->increment('views_count');
            $seen[] = $video->id;
            $request->session()->put('seen_videos', array_slice($seen, -300));
        }

        return response()->json(['count' => (int) DB::table('videos')->where('id', $video->id)->value('views_count')]);
    }

    public function share(Video $video)
    {
        DB::table('videos')->where('id', $video->id)->increment('shares_count');

        return response()->json(['count' => (int) DB::table('videos')->where('id', $video->id)->value('shares_count')]);
    }

    public function follow(Request $request, User $user)
    {
        $me = $request->user();
        abort_if($me->id === $user->id, 422, 'You cannot follow yourself.');

        $where = ['follower_id' => $me->id, 'following_id' => $user->id];
        if (DB::table('follows')->where($where)->delete()) {
            Activity::forget($user->id, $me->id, 'follow');
            $following = false;
        } else {
            DB::table('follows')->insertOrIgnore($where + ['created_at' => now(), 'updated_at' => now()]);
            Activity::notify($user->id, $me->id, 'follow');
            $following = true;
        }

        return response()->json([
            'following' => $following,
            'followers' => DB::table('follows')->where('following_id', $user->id)->count(),
        ]);
    }

    private function toggle(string $table, User $user, Video $video, string $counter, string $key, ?string $notify)
    {
        $where = ['user_id' => $user->id, 'video_id' => $video->id];

        if (DB::table($table)->where($where)->delete()) {
            DB::table('videos')->where('id', $video->id)->where($counter, '>', 0)->decrement($counter);
            if ($notify) {
                Activity::forget($video->user_id, $user->id, $notify, $video->id);
            }
            $on = false;
        } else {
            if (DB::table($table)->insertOrIgnore($where + ['created_at' => now(), 'updated_at' => now()])) {
                DB::table('videos')->where('id', $video->id)->increment($counter);
                if ($notify) {
                    Activity::notify($video->user_id, $user->id, $notify, $video->id);
                }
            }
            $on = true;
        }

        return response()->json([$key => $on, 'count' => (int) DB::table('videos')->where('id', $video->id)->value($counter)]);
    }
}
