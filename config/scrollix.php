<?php

return [
    // Defaults. The admin panel (Settings) overrides these and stores them in the database.
    'brand' => [
        'app_name' => env('APP_NAME', 'Scrollix'),
        'tagline' => 'Watch, create and share short videos',
        'color_primary' => '#7B61FF',
        'color_secondary' => '#FF5C8A',
        'theme' => 'dark',
        'android_url' => '',          // optional APK link (e.g. made from the site with PWABuilder)
        'registration_open' => '1',
    ],

    // Colour schemes the admin can pick with one click
    'presets' => [
        'Violet' => ['#7B61FF', '#FF5C8A'],
        'Ocean' => ['#0EA5E9', '#22D3EE'],
        'Sunset' => ['#F97316', '#EF4444'],
        'Emerald' => ['#10B981', '#84CC16'],
        'Royal' => ['#4F46E5', '#A855F7'],
        'Rose' => ['#E11D48', '#FB7185'],
        'Gold' => ['#D97706', '#FACC15'],
        'Mono' => ['#64748B', '#E2E8F0'],
    ],

    'max_upload_mb' => 100,

    // Video compression (needs ffmpeg on the server)
    'ffmpeg' => env('FFMPEG_PATH', 'ffmpeg'),
    'compress' => [
        'max_side' => 720,        // shorter side of the output, e.g. 720x1280
        'crf' => 28,              // libx264 quality: higher = smaller file (23-30 is sensible)
        'preset' => 'veryfast',   // libx264 speed
        'max_bitrate' => '2200k',
        'audio_bitrate' => '96k',
        'max_fps' => 30,
    ],
];
