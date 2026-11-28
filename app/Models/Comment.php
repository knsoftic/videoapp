<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    protected $fillable = ['user_id', 'video_id', 'body'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /** Comment owner, video owner and admins can delete. */
    public function canDelete(?User $user): bool
    {
        return $user && ($user->id === $this->user_id || $user->id === $this->video->user_id || $user->is_admin);
    }
}
