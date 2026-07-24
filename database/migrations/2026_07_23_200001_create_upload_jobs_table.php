<?php

declare(strict_types=1);

use App\Enums\UploadStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upload_jobs', function (Blueprint $table) {
            $table->id();
            // FK named for the model it points at (GeneratedClip). The spec calls
            // this "clip_id" conceptually; the column matches the table.
            $table->foreignId('generated_clip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('youtube_account_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default(UploadStatus::Waiting->value)->index();
            $table->unsignedTinyInteger('progress')->default(0)->comment('0-100');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('published_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upload_jobs');
    }
};
