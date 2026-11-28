<?php

namespace App\Http\Controllers;

use App\Models\Video;

/** Duet / Stitch recorder page */
class RemixController extends Controller
{
    public function create(string $type, Video $video)
    {
        $video->load('user');
        abort_unless($video->isPublished(), 404);

        return view('remix', ['type' => $type, 'video' => $video]);
    }
}
