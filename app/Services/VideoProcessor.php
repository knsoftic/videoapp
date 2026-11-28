<?php

namespace App\Services;

use App\Models\Sound;
use App\Models\Video;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Turns an upload into the final video with ffmpeg:
 *  - editor: trim, filter, speed, mirror, original volume, added sound (+ its volume)
 *  - duet (side by side with another video) and stitch (5 s of another video, then yours)
 *  - compression: H.264 + AAC MP4, shorter side 720px, max 30 fps, faststart
 *  - thumbnail + "original sound" that others can reuse
 * Without ffmpeg the upload is published as it is.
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
            $this->encoder = '';
            foreach (['libx264', 'libopenh264', 'h264_mf'] as $enc) {
                if (preg_match('/^\s*V\S*\s+'.preg_quote($enc, '/').'\s/m', $p->getOutput())) {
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
        $edit = $video->edit ?? [];
        $updates = ['status' => 'ready', 'original_size' => $originalSize ?: $video->size, 'process_error' => null];

        try {
            if (! $this->available()) {
                throw new \RuntimeException('ffmpeg is not installed - kept the original file.');
            }
            $encoder = $this->encoder();
            if (! $encoder) {
                throw new \RuntimeException('No H.264 encoder in ffmpeg - kept the original file.');
            }

            $info = $this->probe($input);
            if ($info['duration'] <= 0) {
                // Browser recordings (MediaRecorder) have no length in the header: rewrite the container once
                $tmp = $disk->path('videos/tmp-'.$video->id.'-'.Str::random(6).'.mkv');
                try {
                    $this->run([$this->ffmpeg(), '-y', '-hide_banner', '-loglevel', 'error', '-i', $input, '-c', 'copy', $tmp], 300);
                    $input = $tmp;
                    $info = $this->probe($tmp);
                } catch (Throwable) {
                    @unlink($tmp);
                    $tmp = null;
                }
            }
            $outRel = 'videos/'.$video->id.'-'.Str::random(12).'.mp4';
            $output = $disk->path($outRel);
            $remix = $video->remix_type && $video->remixOf ? $video->remixOf : null;
            $sound = $video->sound_id && ! $remix ? Sound::find($video->sound_id) : null;
            $soundFile = $sound ? $disk->path($sound->path) : null;
            $edited = $remix || $sound || $this->isEdited($edit);

            if ($remix && $video->remix_type === 'duet') {
                $args = $this->duetArgs($input, $info, $disk->path($remix->path), $this->probe($disk->path($remix->path)), $output, $encoder);
            } elseif ($remix && $video->remix_type === 'stitch') {
                $args = $this->stitchArgs($input, $info, $disk->path($remix->path), $this->probe($disk->path($remix->path)), $edit, $output, $encoder);
            } else {
                $args = $this->editArgs($input, $info, $edit, $soundFile && is_file($soundFile) ? $soundFile : null, $edit['sound_volume'] ?? 1, $output, $encoder);
            }
            try {
                $this->run($args, 1700);
            } catch (Throwable $e) {
                // e.g. a filter missing in this ffmpeg build: try again without the colour filter
                if (! $remix && ($edit['filter'] ?? 'none') !== 'none') {
                    $edit['filter'] = 'none';
                    $this->run($this->editArgs($input, $info, $edit, $soundFile && is_file($soundFile) ? $soundFile : null, $edit['sound_volume'] ?? 1, $output, $encoder), 1700);
                    $updates['process_error'] = 'Filter not available on this server - posted without it.';
                } else {
                    throw $e;
                }
            }

            $final = $video->path;
            $newSize = (int) @filesize($output);
            $plainBrowserFile = in_array($video->mime, ['video/mp4', 'video/webm'], true);
            if ($newSize > 0 && ($edited || $newSize < $originalSize * 0.95 || ! $plainBrowserFile)) {
                $final = $outRel;
                $updates += ['path' => $outRel, 'size' => $newSize, 'mime' => 'video/mp4'];
            } else {
                @unlink($output);                  // original was already small enough
            }

            $finalPath = $disk->path($final);
            $finalInfo = $final === $video->path ? $info : $this->probe($finalPath);
            $updates += $this->thumbnail($video, $finalPath, $finalInfo);
            $updates += ['duration' => (int) round($finalInfo['duration']), 'width' => $finalInfo['width'], 'height' => $finalInfo['height']];

            // Sound: remixes keep the original's sound, others get their own "original sound"
            if ($remix) {
                $updates['sound_id'] = $remix->sound_id;
            } elseif (! $sound && $finalInfo['audio']) {
                $updates['sound_id'] = $this->originalSound($video, $finalPath, $finalInfo)?->id;
            }

            if ($final !== $video->path) {
                $disk->delete($video->path);
            }
        } catch (Throwable $e) {
            Log::warning('Video '.$video->id.' processing: '.$e->getMessage());
            $updates['process_error'] = Str::limit($e->getMessage(), 490);
        }
        if (! empty($tmp)) {
            @unlink($tmp);
        }

        $video->forceFill($updates)->save();
    }

    public function isEdited(array $e): bool
    {
        return ($e['start'] ?? 0) > 0 || ($e['end'] ?? 0) > 0 || ($e['filter'] ?? 'none') !== 'none'
            || ($e['speed'] ?? 1) != 1 || ($e['volume'] ?? 1) != 1 || ! empty($e['flip']);
    }

    /** Normal upload: trim, filter, speed, mirror, volumes, optional added sound. */
    private function editArgs(string $in, array $info, array $e, ?string $soundFile, float $soundVol, string $out, string $encoder): array
    {
        $args = [$this->ffmpeg(), '-y', '-hide_banner', '-loglevel', 'error'];
        $start = max(0, (float) ($e['start'] ?? 0));
        $end = (float) ($e['end'] ?? 0);
        if ($start > 0) {
            array_push($args, '-ss', (string) $start);
        }
        if ($end > $start) {
            array_push($args, '-t', (string) round($end - $start, 2));
        }
        array_push($args, '-i', $in);
        if ($soundFile) {
            array_push($args, '-stream_loop', '-1', '-i', $soundFile);
        }

        $speed = (float) ($e['speed'] ?? 1);
        $v = [];
        if (! empty($e['flip'])) {
            $v[] = 'hflip';
        }
        $filter = config('scrollix.filters.'.($e['filter'] ?? 'none').'.2');
        if ($filter) {
            $v[] = $filter;
        }
        if ($speed != 1) {
            $v[] = 'setpts=PTS/'.$speed;
        }
        $v[] = $this->scaleFilter();
        if ($info['fps'] * $speed > config('scrollix.compress.max_fps') + 1) {
            $v[] = 'fps='.config('scrollix.compress.max_fps');
        }
        $graph = ['[0:v]'.implode(',', $v).'[v]'];

        $audio = [];
        $vol = (float) ($e['volume'] ?? 1);
        if ($info['audio'] && $vol > 0) {
            $a = [];
            if ($speed != 1) {
                $a[] = 'atempo='.$speed;
            }
            if ($vol != 1) {
                $a[] = 'volume='.$vol;
            }
            $graph[] = '[0:a]'.($a ? implode(',', $a) : 'anull').'[a0]';
            $audio[] = '[a0]';
        }
        if ($soundFile && $soundVol > 0) {
            $graph[] = '[1:a]volume='.$soundVol.'[a1]';
            $audio[] = '[a1]';
        }
        $map = ['-map', '[v]'];
        if (count($audio) === 2) {
            $graph[] = '[a0][a1]amix=inputs=2:duration=first:dropout_transition=0,volume=2[a]';
            array_push($map, '-map', '[a]');
        } elseif ($audio) {
            array_push($map, '-map', $audio[0]);
        }

        return array_merge($args, ['-filter_complex', implode(';', $graph)], $map, $this->encodeArgs($encoder, (bool) $audio),
            $soundFile ? ['-shortest'] : [], ['-movflags', '+faststart', $out]);
    }

    /** Duet: your recording on the left, the other video on the right (black bars top/bottom). */
    private function duetArgs(string $rec, array $recInfo, string $orig, array $origInfo, string $out, string $encoder): array
    {
        $half = 'scale=360:640:force_original_aspect_ratio=increase,crop=360:640,setsar=1';
        $graph = [
            "[0:v]{$half},fps=30[l]",
            "[1:v]{$half},fps=30[r]",
            '[l][r]hstack=inputs=2:shortest=1,pad=720:1280:0:320:black[v]',
        ];
        $audio = [];
        if ($recInfo['audio']) {
            $audio[] = '[0:a]';
        }
        if ($origInfo['audio']) {
            $audio[] = '[1:a]';
        }
        $map = ['-map', '[v]'];
        if (count($audio) === 2) {
            $graph[] = '[0:a][1:a]amix=inputs=2:duration=first:dropout_transition=0,volume=2[a]';
            array_push($map, '-map', '[a]');
        } elseif ($audio) {
            array_push($map, '-map', $audio[0] === '[0:a]' ? '0:a' : '1:a');
        }

        return array_merge(
            [$this->ffmpeg(), '-y', '-hide_banner', '-loglevel', 'error', '-i', $rec, '-i', $orig, '-filter_complex', implode(';', $graph)],
            $map, $this->encodeArgs($encoder, (bool) $audio), ['-t', (string) max(1, round($recInfo['duration'] ?: 60, 2)), '-movflags', '+faststart', $out]
        );
    }

    /** Stitch: up to 5 seconds of the other video, then your recording. */
    private function stitchArgs(string $rec, array $recInfo, string $orig, array $origInfo, array $e, string $out, string $encoder): array
    {
        $start = max(0, (float) ($e['stitch_start'] ?? 0));
        $len = min(5, max(1, (float) ($e['stitch_len'] ?? 5)));
        $fit = 'scale=720:1280:force_original_aspect_ratio=decrease,pad=720:1280:(ow-iw)/2:(oh-ih)/2:black,setsar=1,fps=30,format=yuv420p';
        $norm = 'aresample=44100,aformat=sample_fmts=fltp:channel_layouts=stereo';
        $recDur = max(0.5, $recInfo['duration'] ?: 1);

        $graph = [
            "[1:v]{$fit}[v1]",
            "[0:v]{$fit}[v0]",
            $origInfo['audio'] ? "[1:a]{$norm},apad,atrim=0:{$len}[a1]" : "anullsrc=r=44100:cl=stereo,atrim=0:{$len}[a1]",
            $recInfo['audio'] ? "[0:a]{$norm},apad,atrim=0:{$recDur}[a0]" : "anullsrc=r=44100:cl=stereo,atrim=0:{$recDur}[a0]",
            '[v1][a1][v0][a0]concat=n=2:v=1:a=1[v][a]',
        ];

        return array_merge(
            [$this->ffmpeg(), '-y', '-hide_banner', '-loglevel', 'error', '-i', $rec, '-ss', (string) $start, '-t', (string) $len, '-i', $orig,
                '-filter_complex', implode(';', $graph), '-map', '[v]', '-map', '[a]'],
            $this->encodeArgs($encoder, true), ['-movflags', '+faststart', $out]
        );
    }

    private function scaleFilter(): string
    {
        $side = (int) config('scrollix.compress.max_side');

        // keep the shorter side <= 720 and both sides even (needed by H.264)
        return "scale=w='if(gt(iw,ih),-2,trunc(min(iw,$side)/2)*2)':h='if(gt(iw,ih),trunc(min(ih,$side)/2)*2,-2)'";
    }

    private function encodeArgs(string $encoder, bool $audio): array
    {
        $c = config('scrollix.compress');
        $video = match ($encoder) {
            'libx264' => ['-c:v', 'libx264', '-preset', $c['preset'], '-crf', (string) $c['crf'],
                '-maxrate', $c['max_bitrate'], '-bufsize', ((int) $c['max_bitrate'] * 2).'k', '-profile:v', 'high', '-pix_fmt', 'yuv420p'],
            'libopenh264' => ['-c:v', 'libopenh264', '-b:v', '1500k', '-pix_fmt', 'yuv420p'],
            default => ['-c:v', $encoder, '-b:v', '1500k', '-pix_fmt', 'nv12'],
        };

        return array_merge($video, $audio ? ['-c:a', 'aac', '-b:a', $c['audio_bitrate'], '-ac', '2'] : ['-an']);
    }

    private function thumbnail(Video $video, string $file, array $info): array
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('thumbs');
        $rel = 'thumbs/'.$video->id.'-'.Str::random(8).'.jpg';
        $at = $info['duration'] > 2 ? 1 : max(0, $info['duration'] / 2);
        $this->run([$this->ffmpeg(), '-y', '-hide_banner', '-loglevel', 'error', '-ss', (string) $at, '-i', $file,
            '-frames:v', '1', '-vf', 'scale=480:-2', '-q:v', '4', $disk->path($rel)], 120);
        if (@filesize($disk->path($rel)) > 0) {
            if ($video->thumbnail_path) {
                $disk->delete($video->thumbnail_path);
            }

            return ['thumbnail_path' => $rel];
        }

        return [];
    }

    /** Saves the video's audio as a reusable "Original sound - name". */
    private function originalSound(Video $video, string $file, array $info): ?Sound
    {
        try {
            $disk = Storage::disk('public');
            $disk->makeDirectory('sounds');
            $rel = 'sounds/orig-'.$video->id.'-'.Str::random(8).'.m4a';
            $this->run([$this->ffmpeg(), '-y', '-hide_banner', '-loglevel', 'error', '-i', $file, '-vn', '-c:a', 'aac', '-b:a', '96k', $disk->path($rel)], 300);
            if (@filesize($disk->path($rel)) < 1000) {
                $disk->delete($rel);

                return null;
            }
            $user = $video->user;

            return Sound::create([
                'title' => 'Original sound - '.$user->name, 'user_id' => $user->id, 'video_id' => $video->id,
                'path' => $rel, 'duration' => (int) round($info['duration']), 'is_library' => false,
            ]);
        } catch (Throwable $e) {
            Log::info('Original sound for video '.$video->id.': '.$e->getMessage());

            return null;
        }
    }

    /** Reads duration / size / fps / audio from `ffmpeg -i` (works without ffprobe). */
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

        return ['duration' => $duration, 'width' => $w, 'height' => $h, 'fps' => $fps, 'audio' => (bool) preg_match('/Stream #\S+.*Audio:/', $out)];
    }

    /** Duration of an audio file in seconds (for the admin music library). */
    public function audioDuration(string $file): int
    {
        return $this->available() ? (int) round($this->probe($file)['duration']) : 0;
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
