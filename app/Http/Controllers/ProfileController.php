<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Viewer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request, string $username)
    {
        $user = User::where('username', $username)->withCount(['followers', 'following'])->firstOrFail();
        $viewer = $request->user();
        $own = $viewer && $viewer->id === $user->id;
        abort_if($user->is_banned && ! ($own || $viewer?->is_admin), 404);

        $tab = $own && in_array($request->query('tab'), ['favorites', 'liked'], true) ? $request->query('tab') : 'videos';
        $videos = match ($tab) {
            'favorites' => $user->bookmarkedVideos()->published()->orderByPivot('created_at', 'desc')->get(),
            'liked' => $user->likedVideos()->published()->orderByPivot('created_at', 'desc')->get(),
            default => $own
                ? $user->videos()->latest('id')->get()
                : $user->videos()->published()->latest('id')->get(),
        };

        return view('profile', [
            'user' => $user,
            'own' => $own,
            'tab' => $tab,
            'videos' => $videos,
            'videoCount' => $own ? $user->videos()->count() : $user->videos()->published()->count(),
            'likes' => $user->likesReceived(),
            'isFollowing' => $viewer && ! $own && $viewer->isFollowing($user),
        ]);
    }

    public function followers(Request $request, string $username)
    {
        return $this->list($request, $username, 'followers');
    }

    public function following(Request $request, string $username)
    {
        return $this->list($request, $username, 'following');
    }

    private function list(Request $request, string $username, string $type)
    {
        $user = User::where('username', $username)->firstOrFail();
        $people = $user->{$type}()->where('is_banned', false)->orderByPivot('created_at', 'desc')->paginate(40);

        return view('follow-list', [
            'user' => $user,
            'type' => $type,
            'people' => $people,
            'followingIds' => Viewer::following($request->user(), $people->pluck('id')->all()),
        ]);
    }

    public function me(Request $request)
    {
        return redirect()->route('profile.show', $request->user()->username);
    }

    public function edit(Request $request)
    {
        return view('profile-edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['username' => strtolower(ltrim((string) $request->input('username'), '@'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:30', Rule::unique('users')->ignore($user->id)],
            'bio' => ['nullable', 'string', 'max:160'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $disk = Storage::disk('public');
        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                $disk->delete($user->avatar_path);
            }
            $user->avatar_path = $this->saveAvatar($request->file('avatar'));
        } elseif ($request->boolean('remove_avatar') && $user->avatar_path) {
            $disk->delete($user->avatar_path);
            $user->avatar_path = null;
        }

        $user->fill(['name' => $data['name'], 'username' => $data['username'], 'bio' => $data['bio'] ?? null])->save();

        return redirect()->route('profile.show', $user->username)->with('toast', 'Profile updated.');
    }

    /** Square 320x320 JPEG (keeps storage small); falls back to the original file without GD. */
    private function saveAvatar(UploadedFile $file): string
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('avatars');
        $src = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;
        if (! $src) {
            return $file->store('avatars', 'public');
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $s = min($w, $h);
        $dst = imagecreatetruecolor(320, 320);
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $s, 2), intdiv($h - $s, 2), 320, 320, $s, $s);
        $rel = 'avatars/'.Str::random(24).'.jpg';
        imagejpeg($dst, $disk->path($rel), 85);
        imagedestroy($src);
        imagedestroy($dst);

        return $rel;
    }
}
