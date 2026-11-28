<?php

return [
    // Defaults. The admin panel (Settings) overrides these and stores them in the database.
    'brand' => [
        'app_name' => env('APP_NAME', 'Scrollix'),
        'tagline' => 'Watch, create and share short videos',
        'color_primary' => '#7B61FF',
        'color_secondary' => '#FF5C8A',
        'theme' => 'dark',
        'android_url' => '/downloads/Scrollix.apk',   // APK made from this site with PWABuilder (admin can change)
        'registration_open' => '1',
        'messages_enabled' => '1',

        // Live streaming: off | p2p (free, small audiences) | livekit (LiveKit Cloud, any size)
        'live_mode' => 'p2p',
        'livekit_url' => '',            // wss://your-project.livekit.cloud
        'livekit_key' => '',
        'livekit_secret' => '',
        'turn_url' => '',               // optional TURN server for p2p on mobile networks
        'turn_username' => '',
        'turn_credential' => '',
    ],

    // Video filters: CSS for the live preview + ffmpeg for the final video
    'filters' => [
        'none' => ['Normal', 'none', ''],
        'vivid' => ['Vivid', 'saturate(1.45) contrast(1.08)', 'eq=saturation=1.45:contrast=1.08'],
        'warm' => ['Warm', 'sepia(.22) saturate(1.15)', 'colorbalance=rs=0.12:gs=0.03:bs=-0.12,eq=saturation=1.1'],
        'cool' => ['Cool', 'saturate(1.05) hue-rotate(12deg) brightness(1.02)', 'colorbalance=rs=-0.1:gs=0.02:bs=0.14'],
        'bw' => ['B&W', 'grayscale(1) contrast(1.12)', 'hue=s=0,eq=contrast=1.12'],
        'vintage' => ['Vintage', 'sepia(.45) contrast(.95) brightness(1.05) saturate(.9)', 'curves=preset=vintage'],
        'fade' => ['Fade', 'contrast(.85) brightness(1.08) saturate(.8)', 'eq=contrast=0.85:brightness=0.05:saturation=0.8'],
        'dramatic' => ['Drama', 'contrast(1.35) saturate(1.2) brightness(.95)', 'eq=contrast=1.35:saturation=1.2:brightness=-0.03'],
        'sepia' => ['Sepia', 'sepia(1)', 'colorchannelmixer=.393:.769:.189:0:.349:.686:.168:0:.272:.534:.131'],
    ],
    'speeds' => [0.5, 0.75, 1, 1.5, 2],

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
