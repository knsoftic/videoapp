<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessVideo;
use App\Models\Sound;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function create()
    {
        $sound = request()->integer('sound') ? Sound::where('is_active', true)->find(request()->integer('sound')) : null;

        return view('upload', ['preSound' => $sound]);
    }

    public function store(Request $request)
    {
        $maxKb = (int) config('scrollix.max_upload_mb') * 1024;
        $request->validate([
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm,video/x-m4v,video/3gpp,video/x-matroska', "max:$maxKb"],
            'caption' => ['nullable', 'string', 'max:500'],
            'sound_id' => ['nullable', 'integer', 'exists:sounds,id'],
            'trim_start' => ['nullable', 'numeric', 'min:0'],
            'trim_end' => ['nullable', 'numeric', 'min:0'],
            'filter' => ['nullable', 'string', 'in:'.implode(',', array_keys(config('scrollix.filters')))],
            'speed' => ['nullable', 'numeric'],
            'volume' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'sound_volume' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'flip' => ['nullable', 'boolean'],
            'remix_type' => ['nullable', 'in:duet,stitch'],
            'remix_of_id' => ['nullable', 'required_with:remix_type', 'integer', 'exists:videos,id'],
            'stitch_start' => ['nullable', 'numeric', 'min:0'],
            'stitch_len' => ['nullable', 'numeric', 'min:1', 'max:5'],
        ], [
            'video.required' => 'Please choose a video.',
            'video.mimetypes' => 'Only MP4, MOV, WEBM, MKV or 3GP videos are allowed.',
            'video.max' => 'Video must be '.config('scrollix.max_upload_mb').' MB or smaller.',
        ]);

        // Editor settings (applied by ffmpeg while compressing)
        $speed = (float) $request->input('speed', 1);
        $start = round((float) $request->input('trim_start', 0), 2);
        $end = round((float) $request->input('trim_end', 0), 2);
        $edit = array_filter([
            'start' => $start > 0 ? $start : null,
            'end' => $end > $start ? $end : null,
            'filter' => $request->input('filter', 'none') !== 'none' ? $request->input('filter') : null,
            'speed' => in_array($speed, config('scrollix.speeds')) && $speed != 1 ? $speed : null,
            'volume' => $request->filled('volume') && (float) $request->input('volume') != 1 ? round((float) $request->input('volume'), 2) : null,
            'sound_volume' => $request->filled('sound_volume') ? round((float) $request->input('sound_volume'), 2) : null,
            'flip' => $request->boolean('flip') ?: null,
            'stitch_start' => $request->input('remix_type') === 'stitch' ? (float) $request->input('stitch_start', 0) : null,
            'stitch_len' => $request->input('remix_type') === 'stitch' ? (float) $request->input('stitch_len', 5) : null,
        ], fn ($v) => $v !== null);

        $remixOf = $request->input('remix_type') ? Video::with('user')->find($request->integer('remix_of_id')) : null;
        abort_if($remixOf && ! $remixOf->isPublished(), 422, 'That video is not available.');
        $sound = ! $remixOf && $request->integer('sound_id') ? Sound::where('is_active', true)->find($request->integer('sound_id')) : null;

        $file = $request->file('video');
        $path = $file->store('videos', 'public');

        $video = $request->user()->videos()->create([
            'caption' => $request->input('caption'),
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'original_size' => $file->getSize(),
            'status' => 'processing',
            'sound_id' => $sound?->id,
            'edit' => $edit ?: null,
            'remix_type' => $remixOf ? $request->input('remix_type') : null,
            'remix_of_id' => $remixOf?->id,
        ]);
        if ($sound) {
            $sound->increment('uses_count');
        }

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
