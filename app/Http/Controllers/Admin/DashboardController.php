<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\User;
use App\Models\Video;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $storage = (int) Video::sum('size');
        $before = (int) Video::sum(DB::raw('GREATEST(original_size, size)'));

        $stats = [
            'users' => User::count(),
            'users_7d' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'banned' => User::where('is_banned', true)->count(),
            'videos' => Video::count(),
            'videos_7d' => Video::where('created_at', '>=', now()->subDays(7))->count(),
            'processing' => Video::where('status', 'processing')->count(),
            'hidden' => Video::where('is_hidden', true)->count(),
            'views' => (int) Video::sum('views_count'),
            'likes' => DB::table('likes')->count(),
            'comments' => Comment::count(),
            'follows' => DB::table('follows')->count(),
            'bookmarks' => DB::table('bookmarks')->count(),
            'shares' => (int) Video::sum('shares_count'),
            'storage' => $storage,
            'saved' => max(0, $before - $storage),
            'saved_pct' => $before > 0 ? round(($before - $storage) / $before * 100) : 0,
        ];

        $from = now()->subDays(13)->startOfDay();
        $uploads = Video::where('created_at', '>=', $from)->selectRaw('DATE(created_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd');
        $signups = User::where('created_at', '>=', $from)->selectRaw('DATE(created_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd');
        $chart = collect(range(13, 0))->map(function ($i) use ($uploads, $signups) {
            $d = now()->subDays($i);

            return ['label' => $d->format('d M'), 'uploads' => (int) ($uploads[$d->toDateString()] ?? 0), 'signups' => (int) ($signups[$d->toDateString()] ?? 0)];
        });

        return view('admin.dashboard', [
            'stats' => $stats,
            'chart' => $chart,
            'chartMax' => max(1, $chart->max('uploads'), $chart->max('signups')),
            'topVideos' => Video::with('user')->orderByDesc('views_count')->limit(5)->get(),
            'topUsers' => User::withCount('followers')->orderByDesc('followers_count')->limit(5)->get(),
            'recentComments' => Comment::with(['user', 'video'])->latest('id')->limit(6)->get(),
        ]);
    }
}
