<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Video extends Model
{
    protected $fillable = [
        'user_id',
        'caption',
        'path',
        'mime',
        'size',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Public URL of the video file (works with artisan serve and XAMPP sub-folders). */
    public function url(): string
    {
        return asset('storage/'.$this->path);
    }
}
