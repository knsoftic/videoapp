<?php

namespace App\Http\Controllers;

use App\Models\Sound;
use Illuminate\Http\Request;

class SoundController extends Controller
{
    /** Sound picker on the upload page (JSON) */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $sounds = Sound::where('is_active', true)
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('title', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('artist', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->when($q === '', fn ($w) => $w->where(fn ($w) => $w->where('is_library', true)->orWhere('uses_count', '>', 0)))
            ->orderByDesc('is_featured')->orderByDesc('is_library')->orderByDesc('uses_count')->latest('id')
            ->limit(50)->get();

        return response()->json(['sounds' => $sounds->map(fn (Sound $s) => [
            'id' => $s->id,
            'title' => $s->title,
            'artist' => $s->artist,
            'url' => $s->url(),
            'duration' => $s->duration,
            'uses' => $s->uses_count,
            'featured' => $s->is_featured,
        ])]);
    }

    public function show(Sound $sound)
    {
        abort_unless($sound->is_active, 404);
        $videos = $sound->videos()->published()->with('user')->orderByDesc('views_count')->latest('id')->limit(90)->get();

        return view('sound', ['sound' => $sound->load('user'), 'videos' => $videos]);
    }
}
