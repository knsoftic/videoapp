<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Video;
use App\Support\Viewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeedController extends Controller
{
    private const PER_PAGE = 6;

    public function forYou(Request $request)
    {
        return $this->page($request, 'foryou');
    }

    public function following(Request $request)
    {
        return $this->page($request, 'following');
    }

    /** Next page for infinite scroll */
    public function more(Request $request)
    {
        $tab = $request->query('tab') === 'following' && $request->user() ? 'following' : 'foryou';
        $page = $this->query($tab, $request->user())->cursorPaginate(self::PER_PAGE);
        $videos = $page->items();

        return response()->json([
            'html' => view('partials.feed-items', ['videos' => $videos] + Viewer::state($request->user(), $videos))->render(),
            'next' => $this->nextUrl($page, $tab),
        ]);
    }

    /** One video, followed by more from the same creator */
    public function show(Request $request, Video $video)
    {
        $video->load(['user', 'sound', 'remixOf.user']);
        $viewer = $request->user();
        abort_unless($video->isPublished() || ($viewer && ($viewer->id === $video->user_id || $viewer->is_admin)), 404);

        $more = Video::published()->with(['user', 'sound', 'remixOf.user'])->where('user_id', $video->user_id)
            ->whereKeyNot($video->id)->latest('id')->limit(30)->get();
        $videos = collect([$video])->concat($more)->all();

        return view('feed', [
            'videos' => $videos,
            'tab' => 'single',
            'nextUrl' => null,
            'backUrl' => route('profile.show', $video->user->username),
            'backTitle' => '@'.$video->user->username,
        ] + Viewer::state($viewer, $videos));
    }

    private function page(Request $request, string $tab)
    {
        $page = $this->query($tab, $request->user())->cursorPaginate(self::PER_PAGE);
        $videos = $page->items();

        return view('feed', [
            'videos' => $videos,
            'tab' => $tab,
            'nextUrl' => $this->nextUrl($page, $tab),
        ] + Viewer::state($request->user(), $videos));
    }

    private function query(string $tab, ?User $user)
    {
        $q = Video::published()->with(['user', 'sound', 'remixOf.user'])->latest('id');
        if ($tab === 'following') {
            $q->whereIn('user_id', DB::table('follows')->where('follower_id', $user?->id ?? 0)->select('following_id'));
        }

        return $q;
    }

    private function nextUrl($page, string $tab): ?string
    {
        return $page->nextCursor() ? route('feed.more', ['tab' => $tab, 'cursor' => $page->nextCursor()->encode()]) : null;
    }
}
