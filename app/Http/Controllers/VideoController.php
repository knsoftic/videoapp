<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessVideo;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function create()
    {
        return view('upload');
    }

    public function store(Request $request)
    {
        $maxKb = (int) config('scrollix.max_upload_mb') * 1024;
        $request->validate([
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm,video/x-m4v,video/3gpp,video/x-matroska', "max:$maxKb"],
            'caption' => ['nullable', 'string', 'max:500'],
        ], [
            'video.required' => 'Please choose a video.',
            'video.mimetypes' => 'Only MP4, MOV, WEBM, MKV or 3GP videos are allowed.',
            'video.max' => 'Video must be '.config('scrollix.max_upload_mb').' MB or smaller.',
        ]);

        $file = $request->file('video');
        $path = $file->store('videos', 'public');

        $video = $request->user()->videos()->create([
            'caption' => $request->input('caption'),
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'original_size' => $file->getSize(),
            'status' => 'processing',
        ]);

        // Compress + thumbnail (runs in the queue worker on the server)
        ProcessVideo::dispatch($video->id);

        $redirect = route('videos.show', $video);
        $message = $video->fresh()->status === 'processing' ? 'Uploaded! Optimizing your video...' : 'Video posted!';

        if ($request->expectsJson()) {
            session()->flash('toast', $message);

            return response()->json(['redirect' => $redirect]);
        }

        return redirect($redirect)->with('toast', $message);
    }

    public function status(Video $video)
    {
        return response()->json(['status' => $video->status]);
    }

    public function destroy(Request $request, Video $video)
    {
        $user = $request->user();
        abort_unless($video->user_id === $user->id || $user->is_admin, 403);

        Storage::disk('public')->delete(array_filter([$video->path, $video->thumbnail_path]));
        $video->delete();

        if ($user->is_admin && ($video->user_id !== $user->id || $request->input('from') === 'admin')) {
            return redirect()->route('admin.videos.index')->with('toast', 'Video deleted.');
        }

        return redirect()->route('profile.show', $user->username)->with('toast', 'Video deleted.');
    }
}
