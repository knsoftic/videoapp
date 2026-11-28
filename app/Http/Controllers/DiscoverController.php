<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Video;
use App\Support\Viewer;
use Illuminate\Http\Request;

class DiscoverController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        if ($q !== '') {
            $term = ltrim($q, '#@');
            $like = '%'.addcslashes($term, '%_\\').'%';
            $users = User::where('is_banned', false)
                ->where(fn ($w) => $w->where('username', 'like', $like)->orWhere('name', 'like', $like))
                ->withCount(['followers', 'videos'])->orderByDesc('followers_count')->limit(20)->get();
            $videos = Video::published()->with('user')->where('caption', 'like', $like)
                ->orderByDesc('views_count')->limit(30)->get();
            $tags = collect($this->trendingTags(1000))
                ->filter(fn ($n, $tag) => str_contains($tag, mb_strtolower($term)))->take(12)->all();
        } else {
            $users = User::where('is_banned', false)->has('videos')
                ->when($request->user(), fn ($w, $me) => $w->whereKeyNot($me->id))
                ->withCount(['followers', 'videos'])->orderByDesc('followers_count')->limit(10)->get();
            $videos = Video::published()->with('user')->orderByDesc('views_count')->latest('id')->limit(30)->get();
            $tags = array_slice($this->trendingTags(500), 0, 15, true);
        }

        return view('discover', [
            'q' => $q,
            'users' => $users,
            'videos' => $videos,
            'tags' => $tags,
            'followingIds' => Viewer::following($request->user(), $users->pluck('id')->all()),
        ]);
    }

    public function tag(string $tag)
    {
        $tag = mb_strtolower($tag);
        $videos = Video::published()->with('user')
            ->where('caption', 'like', '%#'.addcslashes($tag, '%_\\').'%')
            ->latest('id')->limit(150)->get()
            ->filter(fn (Video $v) => in_array($tag, $v->hashtags(), true))->values();

        return view('tag', [
            'tag' => $tag,
            'videos' => $videos,
            'views' => $videos->sum('views_count'),
        ]);
    }

    /** @return array<string,int> hashtag => number of videos, most used first */
    private function trendingTags(int $scan): array
    {
        $counts = [];
        Video::published()->latest('id')->limit($scan)->pluck('caption')->each(function ($caption) use (&$counts) {
            preg_match_all('/(?:^|\s)#([\p{L}\p{N}_]{1,50})/u', (string) $caption, $m);
            foreach (array_unique(array_map('mb_strtolower', $m[1])) as $t) {
                $counts[$t] = ($counts[$t] ?? 0) + 1;
            }
        });
        arsort($counts);

        return $counts;
    }
}
