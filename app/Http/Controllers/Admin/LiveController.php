<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Live;

class LiveController extends Controller
{
    public function index()
    {
        return view('admin.live', [
            'onAir' => Live::onAir()->with('user')->latest('id')->get(),
            'recent' => Live::with('user')->latest('id')->limit(50)->get(),
        ]);
    }

    public function end(Live $live)
    {
        $live->end();

        return back()->with('toast', 'LIVE ended.');
    }
}
