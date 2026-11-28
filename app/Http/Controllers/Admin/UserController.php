<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $filter = $request->query('filter', 'all');
        $sort = $request->query('sort', 'latest');

        $users = User::query()
            ->withCount(['videos', 'followers', 'following', 'comments'])
            ->withSum('videos as likes_received', 'likes_count')
            ->withSum('videos as views_received', 'views_count')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w
                ->where('name', 'like', "%$q%")->orWhere('username', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->when($filter === 'admins', fn ($w) => $w->where('is_admin', true))
            ->when($filter === 'banned', fn ($w) => $w->where('is_banned', true))
            ->when($sort === 'followers', fn ($w) => $w->orderByDesc('followers_count'))
            ->when($sort === 'videos', fn ($w) => $w->orderByDesc('videos_count'))
            ->when($sort === 'likes', fn ($w) => $w->orderByDesc('likes_received'))
            ->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'q', 'filter', 'sort'));
    }

    public function show(User $user)
    {
        $user->loadCount(['videos', 'followers', 'following', 'comments', 'likedVideos', 'bookmarkedVideos'])
            ->loadSum('videos as likes_received', 'likes_count')
            ->loadSum('videos as views_received', 'views_count')
            ->loadSum('videos as storage_used', 'size');

        return view('admin.users.show', [
            'user' => $user,
            'videos' => $user->videos()->latest('id')->get(),
            'followers' => $user->followers()->orderByPivot('created_at', 'desc')->limit(30)->get(),
            'following' => $user->following()->orderByPivot('created_at', 'desc')->limit(30)->get(),
            'comments' => $user->comments()->with('video')->latest('id')->limit(30)->get(),
        ]);
    }

    public function ban(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot suspend yourself.');
        $user->forceFill(['is_banned' => ! $user->is_banned])->save();

        return back()->with('toast', $user->is_banned ? "@{$user->username} suspended." : "@{$user->username} restored.");
    }

    public function admin(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot change your own admin role.');
        $user->forceFill(['is_admin' => ! $user->is_admin])->save();

        return back()->with('toast', $user->is_admin ? "@{$user->username} is now an admin." : "@{$user->username} is no longer an admin.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot delete your own account here.');

        $disk = Storage::disk('public');
        foreach ($user->videos as $video) {
            $disk->delete(array_filter([$video->path, $video->thumbnail_path]));
        }
        if ($user->avatar_path) {
            $disk->delete($user->avatar_path);
        }
        // counters on other people's videos
        foreach (['likes' => 'likes_count', 'bookmarks' => 'bookmarks_count'] as $table => $counter) {
            DB::table('videos')->whereIn('id', DB::table($table)->where('user_id', $user->id)->select('video_id'))
                ->where($counter, '>', 0)->decrement($counter);
        }
        $commented = DB::table('comments')->where('user_id', $user->id)->select('video_id', DB::raw('COUNT(*) c'))->groupBy('video_id')->get();
        foreach ($commented as $row) {
            DB::table('videos')->where('id', $row->video_id)->update(['comments_count' => DB::raw('GREATEST(comments_count - '.(int) $row->c.', 0)')]);
        }

        $name = $user->username;
        $user->delete();

        return redirect()->route('admin.users.index')->with('toast', "@$name deleted with all their videos.");
    }
}
