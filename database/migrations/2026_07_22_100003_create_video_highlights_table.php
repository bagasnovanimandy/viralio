<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_highlights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('reason')->nullable();
            $table->string('start_time')->comment('HH:MM:SS');
            $table->string('end_time')->comment('HH:MM:SS');
            $table->unsignedSmallInteger('start_seconds')->default(0);
            $table->unsignedSmallInteger('end_seconds')->default(0);
            $table->unsignedTinyInteger('score')->default(0);
            $table->unsignedTinyInteger('hook')->default(0);
            $table->unsignedTinyInteger('emotion')->default(0);
            $table->unsignedTinyInteger('curiosity')->default(0);
            $table->unsignedTinyInteger('education')->default(0);
            $table->unsignedTinyInteger('entertainment')->default(0);
            $table->unsignedTinyInteger('shareability')->default(0);
            $table->json('raw')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_highlights');
    }
};
