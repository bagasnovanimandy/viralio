<?php

declare(strict_types=1);

use App\Enums\VideoStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('youtube_url');
            $table->string('youtube_id')->nullable()->index();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('channel')->nullable();
            $table->unsignedInteger('duration')->nullable()->comment('seconds');
            $table->string('thumbnail_url')->nullable();
            $table->string('video_path')->nullable();
            $table->string('audio_path')->nullable();
            $table->string('status')->default(VideoStatus::Pending->value)->index();
            $table->json('metadata')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processing_started_at')->nullable();
            $table->timestamp('processing_completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
