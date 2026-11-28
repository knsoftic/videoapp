<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sound extends Model
{
    protected $fillable = ['title', 'artist', 'user_id', 'video_id', 'path', 'duration', 'is_library', 'is_featured', 'is_active'];

    protected function casts(): array
    {
        return ['is_library' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }

    public function label(): string
    {
        return $this->artist ? $this->title.' - '.$this->artist : $this->title;
    }
}
