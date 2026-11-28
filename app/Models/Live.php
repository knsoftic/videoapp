<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Live extends Model
{
    protected $fillable = ['user_id', 'title', 'provider', 'room', 'status', 'last_ping_at', 'ended_at'];

    protected function casts(): array
    {
        return ['last_ping_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Live right now (host pinged in the last 45 seconds) */
    public function scopeOnAir(Builder $q): Builder
    {
        return $q->where('status', 'live')->where('last_ping_at', '>=', now()->subSeconds(45));
    }

    public function isOnAir(): bool
    {
        return $this->status === 'live' && $this->last_ping_at && $this->last_ping_at->gte(now()->subSeconds(45));
    }

    public function viewerCount(): int
    {
        return DB::table('live_viewers')->where('live_id', $this->id)->where('last_seen_at', '>=', now()->subSeconds(20))->count();
    }

    public function end(): void
    {
        $this->forceFill(['status' => 'ended', 'ended_at' => now()])->save();
        DB::table('live_signals')->where('live_id', $this->id)->delete();
    }
}
