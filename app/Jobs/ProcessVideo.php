<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\VideoProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessVideo implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;
    public int $tries = 2;

    public function __construct(public int $videoId)
    {
    }

    public function handle(VideoProcessor $processor): void
    {
        $video = Video::find($this->videoId);
        if ($video && $video->status === 'processing') {
            $processor->process($video);
        }
    }

    public function failed(?Throwable $e): void
    {
        // Never leave a video stuck: publish the original
        Video::whereKey($this->videoId)->update([
            'status' => 'ready',
            'process_error' => mb_substr((string) $e?->getMessage(), 0, 490),
        ]);
    }
}
