<?php

namespace App\Http\Controllers;

use App\Models\Setting;

/** Makes the website installable as an app (Android "Install app" / iPhone "Add to Home Screen"). */
class PwaController extends Controller
{
    public function manifest()
    {
        $b = Setting::brand();

        return response()->json([
            'id' => '/',
            'name' => $b['app_name'],
            'short_name' => mb_substr($b['app_name'], 0, 12),
            'description' => $b['tagline'],
            'start_url' => '/?source=app',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#000000',
            'theme_color' => '#000000',
            'categories' => ['entertainment', 'social', 'video'],
            'icons' => [
                ['src' => pwa_icon('192'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => pwa_icon('512'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => pwa_icon('maskable'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES);
    }

    /** App icon drawn in the admin's brand colours (gradient + play symbol). */
    public function icon(string $size)
    {
        $b = Setting::brand();
        $maskable = $size === 'maskable';
        $px = $maskable ? 512 : (int) $size;
        $file = storage_path('framework/cache/pwa-'.md5($size.$b['color_primary'].$b['color_secondary']).'.png');

        if (! is_file($file)) {
            if (! function_exists('imagecreatetruecolor')) {
                return response()->file(public_path('icon.svg'), ['Content-Type' => 'image/svg+xml']);
            }
            $this->draw($file, $px, $maskable, $b['color_primary'], $b['color_secondary']);
        }

        return response()->file($file, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=604800']);
    }

    private function draw(string $file, int $px, bool $maskable, string $c1, string $c2): void
    {
        $s = 2;                                     // draw 2x and scale down = smooth edges
        $n = $px * $s;
        $img = imagecreatetruecolor($n, $n);
        imagesavealpha($img, true);
        imagealphablending($img, false);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagealphablending($img, true);

        [$r1, $g1, $b1] = array_map('intval', explode(',', hex_rgb($c1)));
        [$r2, $g2, $b2] = array_map('intval', explode(',', hex_rgb($c2)));
        $radius = $maskable ? 0 : (int) ($n * 0.22);

        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($radius && ! $this->insideRounded($x, $y, $n, $radius)) {
                    continue;
                }
                $t = ($x + $y) / (2 * $n);           // diagonal gradient
                $col = imagecolorallocate($img, (int) ($r1 + ($r2 - $r1) * $t), (int) ($g1 + ($g2 - $g1) * $t), (int) ($b1 + ($b2 - $b1) * $t));
                imagesetpixel($img, $x, $y, $col);
            }
        }

        // white play triangle (smaller on maskable icons so it stays inside the safe zone)
        $k = $maskable ? 0.30 : 0.38;
        $cx = $n / 2 + $n * 0.03;
        $cy = $n / 2;
        $h = $n * $k;
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefilledpolygon($img, [
            (int) ($cx - $h * 0.45), (int) ($cy - $h * 0.55),
            (int) ($cx - $h * 0.45), (int) ($cy + $h * 0.55),
            (int) ($cx + $h * 0.55), (int) $cy,
        ], $white);

        $out = imagecreatetruecolor($px, $px);
        imagesavealpha($out, true);
        imagealphablending($out, false);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $img, 0, 0, 0, 0, $px, $px, $n, $n);
        imagepng($out, $file);
        imagedestroy($img);
        imagedestroy($out);
    }

    private function insideRounded(int $x, int $y, int $n, int $r): bool
    {
        $cx = $x < $r ? $r : ($x >= $n - $r ? $n - $r - 1 : $x);
        $cy = $y < $r ? $r : ($y >= $n - $r ? $n - $r - 1 : $y);

        return ($x - $cx) ** 2 + ($y - $cy) ** 2 <= $r * $r;
    }
}
