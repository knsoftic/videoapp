<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Video extends Model
{
    protected $fillable = [
        'user_id', 'sound_id', 'caption', 'path', 'thumbnail_path', 'mime', 'size', 'original_size', 'status',
        'process_error', 'edit', 'duration', 'width', 'height', 'is_hidden', 'remix_type', 'remix_of_id',
    ];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'edit' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sound(): BelongsTo
    {
        return $this->belongsTo(Sound::class);
    }

    public function remixOf(): BelongsTo
    {
        return $this->belongsTo(Video::class, 'remix_of_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function likers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'likes')->withTimestamps();
    }

    public function bookmarkers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bookmarks')->withTimestamps();
    }

    /**
     * Videos everyone can see: processed, not hidden by admin, owner not banned.
     * A video stuck in "processing" for 10+ minutes (e.g. no queue worker yet) is shown anyway.
     */
    public function scopePublished(Builder $q): Builder
    {
        $col = fn (string $c) => $q->qualifyColumn($c);   // avoid clashes with pivot tables (likes, bookmarks)

        return $q->where($col('is_hidden'), false)
            ->where(fn ($w) => $w->where($col('status'), 'ready')
                ->orWhere(fn ($w) => $w->where($col('status'), 'processing')->where($col('created_at'), '<', now()->subMinutes(10))))
            ->whereHas('user', fn ($u) => $u->where('is_banned', false));
    }

    public function isPublished(): bool
    {
        return ! $this->is_hidden && ! $this->user->is_banned
            && ($this->status === 'ready' || $this->created_at < now()->subMinutes(10));
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }

    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail_path ? asset('storage/'.$this->thumbnail_path) : null;
    }

    /** @return list<string> lower-case hashtags without '#' */
    public function hashtags(): array
    {
        preg_match_all('/(?:^|\s)#([\p{L}\p{N}_]{1,50})/u', (string) $this->caption, $m);

        return array_values(array_unique(array_map('mb_strtolower', $m[1])));
    }
}
