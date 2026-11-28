<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    private const PER_PAGE = 6;

    /** Home: the scroll feed (first page is rendered on the server). */
    public function index()
    {
        $page = Video::with('user')->latest('id')->cursorPaginate(self::PER_PAGE);

        return view('feed', [
            'videos' => $page->items(),
            'nextUrl' => $page->nextPageUrl() ? route('feed', ['cursor' => $page->nextCursor()->encode()]) : null,
        ]);
    }

    /** Next page of the feed for infinite scroll (JSON with rendered HTML). */
    public function feed()
    {
        $page = Video::with('user')->latest('id')->cursorPaginate(self::PER_PAGE);

        return response()->json([
            'html' => view('partials.feed-items', ['videos' => $page->items()])->render(),
            'next' => $page->nextPageUrl() ? route('feed', ['cursor' => $page->nextCursor()->encode()]) : null,
        ]);
    }

    /** One video, followed by the rest of that user's videos. */
    public function show(Video $video)
    {
        $video->load('user');
        $more = $video->user->videos()->with('user')->whereKeyNot($video->id)->latest('id')->get();

        return view('feed', [
            'videos' => collect([$video])->concat($more)->all(),
            'nextUrl' => null,
            'backUrl' => route('profile.show', $video->user->username),
            'backTitle' => '@'.$video->user->username,
        ]);
    }

    public function create()
    {
        return view('upload');
    }

    public function store(Request $request)
    {
        $request->validate([
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm,video/x-m4v,video/3gpp', 'max:102400'],
            'caption' => ['nullable', 'string', 'max:500'],
        ], [
            'video.required' => 'Please choose a video.',
            'video.mimetypes' => 'Only MP4, MOV, WEBM or 3GP videos are allowed.',
            'video.max' => 'Video must be 100 MB or smaller.',
        ]);

        $file = $request->file('video');
        $path = $file->store('videos', 'public');

        $video = $request->user()->videos()->create([
            'caption' => $request->input('caption'),
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        $redirect = route('videos.show', $video);

        if ($request->expectsJson()) {
            session()->flash('toast', 'Video uploaded!');

            return response()->json(['redirect' => $redirect]);
        }

        return redirect($redirect)->with('toast', 'Video uploaded!');
    }

    public function destroy(Request $request, Video $video)
    {
        abort_unless($video->user_id === $request->user()->id, 403);

        Storage::disk('public')->delete($video->path);
        $video->delete();

        return redirect()->route('profile.show', $request->user()->username)->with('toast', 'Video deleted.');
    }
}
