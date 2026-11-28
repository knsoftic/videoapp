<?php

use App\Models\Setting;
use Illuminate\Support\HtmlString;

if (! function_exists('setting')) {
    /** Read an admin setting (falls back to config/scrollix.php). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default ?? config("scrollix.brand.$key"));
    }
}

if (! function_exists('fmt_count')) {
    /** 1234 -> 1.2K, 2500000 -> 2.5M */
    function fmt_count(int|float|null $n): string
    {
        $n = (int) $n;
        if ($n < 1000) {
            return (string) $n;
        }
        foreach ([1_000_000_000 => 'B', 1_000_000 => 'M', 1_000 => 'K'] as $size => $suffix) {
            if ($n >= $size) {
                $v = $n / $size;

                return rtrim(rtrim(number_format($v, $v < 10 ? 1 : 0, '.', ''), '0'), '.').$suffix;
            }
        }

        return (string) $n;
    }
}

if (! function_exists('fmt_bytes')) {
    function fmt_bytes(int|float|null $bytes): string
    {
        $bytes = (float) $bytes;
        foreach (['GB' => 1073741824, 'MB' => 1048576, 'KB' => 1024] as $unit => $size) {
            if ($bytes >= $size) {
                return round($bytes / $size, 1).' '.$unit;
            }
        }

        return (int) $bytes.' B';
    }
}

if (! function_exists('caption_html')) {
    /** Escapes a caption and turns #hashtags and @mentions into links. */
    function caption_html(?string $text): HtmlString
    {
        $html = e((string) $text);
        $html = preg_replace_callback('/(^|\s)#([\p{L}\p{N}_]{1,50})/u', function ($m) {
            return $m[1].'<a class="tag-link" href="'.e(route('tag', mb_strtolower($m[2]))).'">#'.$m[2].'</a>';
        }, $html);
        $html = preg_replace_callback('/(^|\s)@([A-Za-z0-9_-]{3,30})/', function ($m) {
            return $m[1].'<a class="tag-link" href="'.e(route('profile.show', strtolower($m[2]))).'">@'.$m[2].'</a>';
        }, $html);

        return new HtmlString($html);
    }
}

if (! function_exists('hex_rgb')) {
    /** '#7B61FF' -> '123, 97, 255' */
    function hex_rgb(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $int = hexdec(substr(str_pad($hex, 6, '0'), 0, 6));

        return (($int >> 16) & 255).', '.(($int >> 8) & 255).', '.($int & 255);
    }
}

if (! function_exists('pwa_icon')) {
    /** App icon URL; changes when the admin changes the colours so phones/browsers fetch the new one. */
    function pwa_icon(string $size = '192'): string
    {
        $b = Setting::brand();

        return route('pwa.icon', $size).'?v='.substr(md5($b['color_primary'].$b['color_secondary']), 0, 8);
    }
}

if (! function_exists('in_app')) {
    /** True when the page is opened inside the Android app (WebView). */
    function in_app(): bool
    {
        return str_contains((string) request()->userAgent(), 'ScrollixApp');
    }
}
