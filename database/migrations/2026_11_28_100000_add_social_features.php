<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 160)->nullable()->after('email');
            $table->string('avatar_path')->nullable()->after('bio');
            $table->boolean('is_admin')->default(false)->after('avatar_path');
            $table->boolean('is_banned')->default(false)->after('is_admin');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->string('thumbnail_path')->nullable()->after('path');
            $table->unsignedBigInteger('original_size')->default(0)->after('size');
            $table->string('status', 20)->default('ready')->after('original_size'); // processing | ready
            $table->string('process_error', 500)->nullable()->after('status');
            $table->unsignedInteger('duration')->default(0);
            $table->unsignedSmallInteger('width')->default(0);
            $table->unsignedSmallInteger('height')->default(0);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->unsignedInteger('bookmarks_count')->default(0);
            $table->unsignedInteger('shares_count')->default(0);
            $table->boolean('is_hidden')->default(false);
            $table->index(['status', 'is_hidden']);
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('following_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['follower_id', 'following_id']);
            $table->index('following_id');
        });

        foreach (['likes', 'bookmarks'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('video_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'video_id']);
                $table->index('video_id');
            });
        }

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('body', 500);
            $table->timestamps();
            $table->index(['video_id', 'id']);
        });

        // Notifications shown in the Inbox (likes, comments, new followers)
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();   // who receives it
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20);                                        // like | comment | follow
            $table->foreignId('video_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('body', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('bookmarks');
        Schema::dropIfExists('likes');
        Schema::dropIfExists('follows');

        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex(['status', 'is_hidden']);
            $table->dropColumn([
                'thumbnail_path', 'original_size', 'status', 'process_error', 'duration', 'width', 'height',
                'views_count', 'likes_count', 'comments_count', 'bookmarks_count', 'shares_count', 'is_hidden',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bio', 'avatar_path', 'is_admin', 'is_banned']);
        });
    }
};
