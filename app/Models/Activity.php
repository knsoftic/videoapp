<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    protected $fillable = ['user_id', 'actor_id', 'type', 'video_id', 'comment_id', 'body', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /** Create an Inbox notification (never for your own actions). */
    public static function notify(int $to, int $actor, string $type, ?int $videoId = null, ?int $commentId = null, ?string $body = null): void
    {
        if ($to === $actor) {
            return;
        }

        if ($type === 'like' || $type === 'follow') {
            // one notification per person per video / follow, refreshed instead of duplicated
            static::updateOrCreate(
                ['user_id' => $to, 'actor_id' => $actor, 'type' => $type, 'video_id' => $videoId],
                ['read_at' => null, 'updated_at' => now()]
            )->touch();

            return;
        }

        static::create([
            'user_id' => $to, 'actor_id' => $actor, 'type' => $type,
            'video_id' => $videoId, 'comment_id' => $commentId, 'body' => $body,
        ]);
    }

    public static function forget(int $to, int $actor, string $type, ?int $videoId = null): void
    {
        static::where(['user_id' => $to, 'actor_id' => $actor, 'type' => $type, 'video_id' => $videoId])->delete();
    }
}
