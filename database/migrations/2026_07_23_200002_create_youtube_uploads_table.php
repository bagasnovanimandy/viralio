<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upload_job_id')->constrained()->cascadeOnDelete();
            // Null until the resumable upload completes — the row is created as a
            // metadata "draft" when the upload job is queued so retries keep the
            // title/tags/privacy the operator entered.
            $table->string('youtube_video_id')->nullable()->index();
            $table->string('youtube_url')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('tags')->nullable();
            $table->string('privacy_status');
            $table->string('category')->nullable();
            $table->unsignedInteger('duration')->nullable()->comment('seconds');
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('likes')->default(0);
            $table->unsignedBigInteger('comments')->default(0);
            $table->unsignedBigInteger('favorites')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_uploads');
    }
};
