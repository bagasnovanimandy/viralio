<?php

declare(strict_types=1);

use App\Enums\ClipStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generated_clips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('video_highlight_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->unsignedTinyInteger('score')->default(0);
            $table->text('reason')->nullable();
            $table->unsignedInteger('duration')->nullable()->comment('seconds');
            $table->string('resolution')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('video_path')->nullable();
            $table->string('subtitle_path')->nullable();
            $table->string('status')->default(ClipStatus::Pending->value)->index();
            $table->unsignedInteger('processing_time')->nullable()->comment('milliseconds');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_clips');
    }
};
