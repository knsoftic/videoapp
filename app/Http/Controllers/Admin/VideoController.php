<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Video;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $filter = $request->query('filter', 'all');
        $sort = $request->query('sort', 'latest');

        $videos = Video::with('user')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('caption', 'like', "%$q%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%$q%")->orWhere('name', 'like', "%$q%"))))
            ->when($filter === 'processing', fn ($w) => $w->where('status', 'processing'))
            ->when($filter === 'hidden', fn ($w) => $w->where('is_hidden', true))
            ->when($filter === 'errors', fn ($w) => $w->whereNotNull('process_error'))
            ->when(in_array($sort, ['views_count', 'likes_count', 'comments_count', 'size'], true), fn ($w) => $w->orderByDesc($sort))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.videos.index', compact('videos', 'q', 'filter', 'sort'));
    }

    public function show(Video $video)
    {
        $video->load('user');

        return view('admin.videos.show', [
            'video' => $video,
            'likers' => $video->likers()->orderByPivot('created_at', 'desc')->limit(60)->get(),
            'savers' => $video->bookmarkers()->orderByPivot('created_at', 'desc')->limit(60)->get(),
            'comments' => $video->comments()->with('user')->latest('id')->limit(100)->get(),
        ]);
    }

    public function hide(Video $video)
    {
        $video->forceFill(['is_hidden' => ! $video->is_hidden])->save();

        return back()->with('toast', $video->is_hidden ? 'Video hidden from everyone.' : 'Video is visible again.');
    }
}
