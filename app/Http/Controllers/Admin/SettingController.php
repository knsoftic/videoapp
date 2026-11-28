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
        ]);
        $data['registration_open'] = $request->boolean('registration_open') ? '1' : '0';
        $data['tagline'] = $data['tagline'] ?? '';
        $data['android_url'] = $data['android_url'] ?? '';

        Setting::put($data);

        return back()->with('toast', 'Settings saved. The website and app use them right away.');
    }
}
