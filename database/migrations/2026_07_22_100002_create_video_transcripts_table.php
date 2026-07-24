<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_transcripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('gemini');
            $table->string('language')->nullable();
            $table->longText('text')->nullable();
            $table->json('segments')->nullable()->comment('timestamped segments');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_transcripts');
    }
};
