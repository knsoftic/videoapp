<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sound;
use App\Services\VideoProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Music library: admin uploads tracks people can add to their videos */
class SoundController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $like = fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('artist', 'like', "%$q%");

        return view('admin.sounds', [
            'q' => $q,
            'library' => Sound::where('is_library', true)->when($q !== '', fn ($w) => $w->where($like))
                ->orderByDesc('is_featured')->orderByDesc('uses_count')->latest('id')->get(),
            'originals' => Sound::where('is_library', false)->with('user')->when($q !== '', fn ($w) => $w->where($like))
                ->orderByDesc('uses_count')->latest('id')->limit(50)->get(),
        ]);
    }

    public function store(Request $request, VideoProcessor $processor)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'artist' => ['nullable', 'string', 'max:120'],
            'audio' => ['required', 'file', 'max:20480', 'mimetypes:audio/mpeg,audio/mp3,audio/mp4,audio/x-m4a,audio/aac,audio/wav,audio/x-wav,audio/ogg,audio/webm,video/mp4'],
            'is_featured' => ['nullable', 'boolean'],
        ], ['audio.mimetypes' => 'Upload an MP3, M4A, AAC, WAV or OGG file.']);

        $path = $request->file('audio')->store('sounds', 'public');
        try {
            $duration = $processor->audioDuration(Storage::disk('public')->path($path));
        } catch (Throwable) {
            $duration = 0;
        }

        Sound::create([
            'title' => $data['title'], 'artist' => $data['artist'] ?? null, 'path' => $path, 'duration' => $duration,
            'is_library' => true, 'is_featured' => $request->boolean('is_featured'), 'is_active' => true,
        ]);

        return back()->with('toast', 'Sound added to the library.');
    }

    public function toggle(Request $request, Sound $sound)
    {
        $field = $request->input('field') === 'featured' ? 'is_featured' : 'is_active';
        $sound->forceFill([$field => ! $sound->{$field}])->save();

        return back()->with('toast', 'Sound updated.');
    }

    public function destroy(Sound $sound)
    {
        Storage::disk('public')->delete($sound->path);
        $sound->delete();

        return back()->with('toast', 'Sound deleted. Videos that used it keep their audio.');
    }
}
