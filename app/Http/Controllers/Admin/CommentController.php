<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $comments = Comment::with(['user', 'video'])
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('body', 'like', "%$q%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%$q%"))))
            ->latest('id')
            ->paginate(30)->withQueryString();

        return view('admin.comments.index', compact('comments', 'q'));
    }
}
