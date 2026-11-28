<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['b' => Setting::brand(), 'presets' => config('scrollix.presets')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:40'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'theme' => ['required', 'in:dark,light'],
            'color_primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_secondary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'android_url' => ['nullable', 'string', 'max:500'],
            'registration_open' => ['nullable', 'boolean'],
            'messages_enabled' => ['nullable', 'boolean'],
            'live_mode' => ['required', 'in:off,p2p,livekit'],
            'livekit_url' => ['nullable', 'string', 'max:255', 'regex:/^wss?:\/\//'],
            'livekit_key' => ['nullable', 'string', 'max:255'],
            'livekit_secret' => ['nullable', 'string', 'max:255'],
            'turn_url' => ['nullable', 'string', 'max:255', 'regex:/^turns?:/'],
            'turn_username' => ['nullable', 'string', 'max:255'],
            'turn_credential' => ['nullable', 'string', 'max:255'],
        ], [
            'livekit_url.regex' => 'LiveKit URL starts with wss:// (copy it from your LiveKit project settings).',
            'turn_url.regex' => 'TURN URL starts with turn: or turns:',
        ]);

        foreach (['registration_open', 'messages_enabled'] as $flag) {
            $data[$flag] = $request->boolean($flag) ? '1' : '0';
        }
        foreach (['tagline', 'android_url', 'livekit_url', 'livekit_key', 'turn_url', 'turn_username'] as $key) {
            $data[$key] = trim((string) ($data[$key] ?? ''));
        }
        // Secrets: an empty box keeps the saved value
        foreach (['livekit_secret', 'turn_credential'] as $secret) {
            if (blank($data[$secret] ?? null)) {
                unset($data[$secret]);
            }
        }
        if ($data['live_mode'] === 'livekit' && (! $data['livekit_url'] || ! $data['livekit_key'] || ! ($data['livekit_secret'] ?? setting('livekit_secret')))) {
            return back()->withInput()->withErrors(['live_mode' => 'For LiveKit, fill in the URL, API key and API secret.']);
        }

        Setting::put($data);

        return back()->with('toast', 'Settings saved. The website and app use them right away.');
    }
}
