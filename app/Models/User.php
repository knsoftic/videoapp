<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'bio',
        'avatar_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_banned' => 'boolean',
        ];
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** People who follow this user */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id')->withTimestamps();
    }

    /** People this user follows */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id')->withTimestamps();
    }

    public function likedVideos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'likes')->withTimestamps();
    }

    public function bookmarkedVideos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'bookmarks')->withTimestamps();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function isFollowing(User|int $user): bool
    {
        $id = $user instanceof User ? $user->id : $user;

        return DB::table('follows')->where('follower_id', $this->id)->where('following_id', $id)->exists();
    }

    /** Total likes on all of this user's videos */
    public function likesReceived(): int
    {
        return (int) $this->videos()->sum('likes_count');
    }

    public function unreadCount(): int
    {
        return $this->activities()->whereNull('read_at')->count();
    }

    public function unreadMessages(): int
    {
        return Message::whereIn('conversation_id', Conversation::for($this)->select('id'))
            ->where('sender_id', '!=', $this->id)->whereNull('read_at')->count();
    }

    /** People to offer in "Send to" when sharing: recent chats, then people you follow */
    public function shareTargets(int $limit = 10)
    {
        $chatIds = Conversation::for($this)->whereNotNull('last_message_at')->orderByDesc('last_message_at')->limit($limit)->get()
            ->map(fn ($c) => $c->user_one_id === $this->id ? $c->user_two_id : $c->user_one_id)->all();
        $ids = array_slice(array_unique(array_merge($chatIds, $this->following()->limit($limit)->pluck('users.id')->all())), 0, $limit);

        return User::whereIn('id', $ids)->where('is_banned', false)->get()->sortBy(fn ($u) => array_search($u->id, $ids))->values();
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }

    public function avatarColor(): string
    {
        $colors = ['#7B61FF', '#FF6B6B', '#1FB6A6', '#F5A524', '#3B82F6', '#E05AD1', '#22C55E', '#F97316'];

        return $colors[$this->id % count($colors)];
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? asset('storage/'.$this->avatar_path) : null;
    }
}
