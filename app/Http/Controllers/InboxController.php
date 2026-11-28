<?php

namespace App\Http\Controllers;

use App\Support\Viewer;
use Illuminate\Http\Request;

class InboxController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $items = $user->activities()->with(['actor', 'video'])->latest('updated_at')->limit(80)->get();
        $unreadIds = $items->whereNull('read_at')->pluck('id')->all();
        $user->activities()->whereNull('read_at')->update(['read_at' => now()]);

        return view('inbox', [
            'items' => $items,
            'unreadIds' => $unreadIds,
            'followingIds' => Viewer::following($user, $items->pluck('actor_id')->unique()->all()),
        ]);
    }
}
