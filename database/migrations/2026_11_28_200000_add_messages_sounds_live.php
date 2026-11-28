<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Direct messages ----
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_one_id')->constrained('users')->cascadeOnDelete();   // smaller user id
            $table->foreignId('user_two_id')->constrained('users')->cascadeOnDelete();   // bigger user id
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['user_one_id', 'user_two_id']);
            $table->index('user_two_id');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->foreignId('video_id')->nullable()->constrained()->nullOnDelete();   // shared video
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
        });

        // ---- Sounds (admin music library + "original sound" of every video) ----
        Schema::create('sounds', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('artist', 120)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('video_id')->nullable();
            $table->string('path');
            $table->unsignedInteger('duration')->default(0);
            $table->unsignedInteger('uses_count')->default(0);
            $table->boolean('is_library')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_library', 'is_active']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreignId('sound_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->text('edit')->nullable()->after('process_error');          // JSON: trim, filter, speed, volumes
            $table->string('remix_type', 10)->nullable();                       // duet | stitch
            $table->foreignId('remix_of_id')->nullable()->constrained('videos')->nullOnDelete();
        });

        // ---- Live streams ----
        Schema::create('lives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120)->nullable();
            $table->string('provider', 10);                    // p2p | livekit
            $table->string('room', 64)->unique();
            $table->string('status', 10)->default('live');     // live | ended
            $table->unsignedInteger('peak_viewers')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->timestamp('last_ping_at')->nullable();    // host heartbeat
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('live_viewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_id')->constrained()->cascadeOnDelete();
            $table->string('peer', 40);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('last_seen_at');
            $table->unique(['live_id', 'peer']);
        });

        Schema::create('live_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_id')->constrained()->cascadeOnDelete();
            $table->string('from_peer', 40);
            $table->string('to_peer', 40);
            $table->string('type', 12);
            $table->mediumText('payload')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['live_id', 'to_peer', 'id']);
        });

        Schema::create('live_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 200);
            $table->timestamp('created_at')->nullable();
            $table->index(['live_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_comments');
        Schema::dropIfExists('live_signals');
        Schema::dropIfExists('live_viewers');
        Schema::dropIfExists('lives');
        Schema::table('videos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('remix_of_id');
            $table->dropConstrainedForeignId('sound_id');
            $table->dropColumn(['edit', 'remix_type']);
        });
        Schema::dropIfExists('sounds');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
