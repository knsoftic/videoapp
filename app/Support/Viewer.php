<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** What the logged-in viewer has liked / saved / followed, for a list of videos (3 small queries). */
class Viewer
{
    public static function state(?User $user, iterable $videos): array
    {
        $videos = collect($videos);
        if (! $user || $videos->isEmpty()) {
            return ['liked' => [], 'saved' => [], 'followingIds' => []];
        }
        $ids = $videos->pluck('id')->all();

        return [
            'liked' => DB::table('likes')->where('user_id', $user->id)->whereIn('video_id', $ids)->pluck('video_id')->all(),
            'saved' => DB::table('bookmarks')->where('user_id', $user->id)->whereIn('video_id', $ids)->pluck('video_id')->all(),
            'followingIds' => self::following($user, $videos->pluck('user_id')->unique()->all()),
        ];
    }

    /** @return list<int> ids (from $userIds) that $user follows */
    public static function following(?User $user, array $userIds): array
    {
        if (! $user || ! $userIds) {
            return [];
        }

        return DB::table('follows')->where('follower_id', $user->id)->whereIn('following_id', $userIds)->pluck('following_id')->all();
    }
}
