<?php

namespace App\Services;

use App\Models\Video;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Compresses uploaded videos with ffmpeg:
 *  - H.264 + AAC in MP4 (plays everywhere), "faststart" so playback begins before the download finishes
 *  - shorter side capped at 720px, frame rate capped at 30 fps
 *  - JPG thumbnail for the profile grid / poster
 * Without ffmpeg the original file is kept and the video is still published.
 */
class VideoProcessor
{
    private ?string $encoder = null;
    private ?bool $available = null;

    public function ffmpeg(): string
    {
        return (string) config('scrollix.ffmpeg', 'ffmpeg');
    }

    public function available(): bool
    {
        if ($this->available === null) {
            try {
                $p = new Process([$this->ffmpeg(), '-hide_banner', '-version']);
                $p->setTimeout(20)->run();
                $this->available = $p->isSuccessful();
            } catch (Throwable) {
                $this->available = false;
            }
        }

        return $this->available;
    }

    /** Best H.264 encoder this ffmpeg build has (servers: libx264). */
    public function encoder(): ?string
    {
        if ($this->encoder === null) {
            $p = new Process([$this->ffmpeg(), '-hide_banner', '-encoders']);
            $p->setTimeout(20)->run();
            $list = $p->getOutput();
            $this->encoder = '';
            foreach (['libx264', 'libopenh264', 'h264_mf'] as $enc) {
                if (preg_match('/^\s*V\S*\s+'.preg_quote($enc, '/').'\s/m', $list)) {
                    $this->encoder = $enc;
                    break;
                }
            }
        }

        return $this->encoder ?: null;
    }

    public function process(Video $video): void
    {
        $disk = Storage::disk('public');
        $input = $disk->path($video->path);
        $originalSize = (int) @filesize($input);
        $updates = ['status' => 'ready', 'original_size' => $originalSize ?: $video->size, 'process_error' => null];

        try {
            if (! $this->available()) {
                throw new \RuntimeException('ffmpeg is not installed - kept the original file.');
            }

            $info = $this->probe($input);
            $final = $video->path;
            $encoder = $this->encoder();

            if ($encoder) {
                $outRel = 'videos/'.$video->id.'-'.Str::random(12).'.mp4';
                $output = $disk->path($outRel);
                $this->run($this->compressArgs($input, $output, $encoder, $info), 1700);

                $newSize = (int) @filesize($output);
                $originalPlaysEverywhere = in_array($video->mime, ['video/mp4', 'video/webm'], true);

                if ($newSize > 0 && ($newSize < $originalSize * 0.95 || ! $originalPlaysEverywhere)) {
                    $final = $outRel;                      // compressed copy wins
                    $updates += ['path' => $outRel, 'size' => $newSize, 'mime' => 'video/mp4'];
                } else {
                    @unlink($output);                      // original was already small enough
                }
            } else {
                $updates['process_error'] = 'No H.264 encoder in ffmpeg - kept the original file.';
            }

            // Thumbnail (first second, or the middle of very short clips)
            $finalPath = $disk->path($final);
            $finalInfo = $final === $video->path ? $info : $this->probe($finalPath);
            $thumbRel = 'thumbs/'.$video->id.'-'.Str::random(8).'.jpg';
            $disk->makeDirectory('thumbs');
            $at = $finalInfo['duration'] > 2 ? 1 : max(0, $finalInfo['duration'] / 2);
            $this->run([
                $this->ffmpeg(), '-y', '-hide_banner', '-loglevel', 'error', '-ss', (string) $at, '-i', $finalPath,
                '-frames:v', '1', '-vf', 'scale=480:-2', '-q:v', '4', $disk->path($thumbRel),
            ], 120);
            if (@filesize($disk->path($thumbRel)) > 0) {
                if ($video->thumbnail_path) {
                    $disk->delete($video->thumbnail_path);
                }
                $updates['thumbnail_path'] = $thumbRel;
            }

            $updates += [
                'duration' => (int) round($finalInfo['duration']),
                'width' => $finalInfo['width'],
                'height' => $finalInfo['height'],
            ];

            if ($final !== $video->path) {
                $disk->delete($video->path);
            }
        } catch (Throwable $e) {
            Log::warning('Video '.$video->id.' processing: '.$e->getMessage());
            $updates['process_error'] = Str::limit($e->getMessage(), 490);
        }

        $video->forceFill($updates)->save();
    }

    private function compressArgs(string $in, string $out, string $encoder, array $info): array
    {
        $c = config('scrollix.compress');
        $side = (int) $c['max_side'];
        // keep the shorter side <= 720 and both sides even (needed by H.264)
        $scale = "scale=w='if(gt(iw,ih),-2,trunc(min(iw,$side)/2)*2)':h='if(gt(iw,ih),trunc(min(ih,$side)/2)*2,-2)'";

        $args = [$this->ffmpeg(), '-y', '-hide_banner', '-loglevel', 'error', '-i', $in,
            '-map', '0:v:0', '-map', '0:a:0?', '-vf', $scale];

        if ($info['fps'] > $c['max_fps'] + 1) {
            array_push($args, '-r', (string) $c['max_fps']);
        }

        $args = match ($encoder) {
            'libx264' => array_merge($args, ['-c:v', 'libx264', '-preset', $c['preset'], '-crf', (string) $c['crf'],
                '-maxrate', $c['max_bitrate'], '-bufsize', ((int) $c['max_bitrate'] * 2).'k',
                '-profile:v', 'high', '-pix_fmt', 'yuv420p']),
            'libopenh264' => array_merge($args, ['-c:v', 'libopenh264', '-b:v', '1500k', '-pix_fmt', 'yuv420p']),
            default => array_merge($args, ['-c:v', $encoder, '-b:v', '1500k', '-pix_fmt', 'nv12']),
        };

        return array_merge($args, ['-c:a', 'aac', '-b:a', $c['audio_bitrate'], '-ac', '2',
            '-movflags', '+faststart', $out]);
    }

    /** Reads duration / size / fps from `ffmpeg -i` (works without ffprobe). */
    public function probe(string $file): array
    {
        $p = new Process([$this->ffmpeg(), '-hide_banner', '-i', $file]);
        $p->setTimeout(60)->run();                       // exits 1 ("no output file") - that's fine
        $out = $p->getErrorOutput().$p->getOutput();

        $duration = 0.0;
        if (preg_match('/Duration:\s*(\d+):(\d+):(\d+(?:\.\d+)?)/', $out, $m)) {
            $duration = $m[1] * 3600 + $m[2] * 60 + (float) $m[3];
        }
        $w = $h = 0;
        $fps = 0.0;
        if (preg_match('/Stream #\S+.*Video:.*?(\d{2,5})x(\d{2,5})/', $out, $m)) {
            [$w, $h] = [(int) $m[1], (int) $m[2]];
        }
        if (preg_match('/Video:.*?([\d.]+)\s*fps/', $out, $m)) {
            $fps = (float) $m[1];
        }
        if (preg_match('/rotat(?:e\s*:\s*|ion of\s*)(-?\d+)/', $out, $m) && abs((int) $m[1]) % 180 === 90) {
            [$w, $h] = [$h, $w];
        }

        return ['duration' => $duration, 'width' => $w, 'height' => $h, 'fps' => $fps];
    }

    private function run(array $args, int $timeout): void
    {
        $p = new Process($args);
        $p->setTimeout($timeout)->run();
        if (! $p->isSuccessful()) {
            throw new \RuntimeException('ffmpeg failed: '.Str::limit(trim($p->getErrorOutput()), 300));
        }
    }
}
