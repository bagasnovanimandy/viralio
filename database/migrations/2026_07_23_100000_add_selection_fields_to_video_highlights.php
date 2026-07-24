<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('video_highlights', function (Blueprint $table) {
            $table->string('category')->nullable()->after('reason');
            $table->unsignedTinyInteger('confidence')->default(0)->after('score');
            $table->text('hook_summary')->nullable()->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('video_highlights', function (Blueprint $table) {
            $table->dropColumn(['category', 'confidence', 'hook_summary']);
        });
    }
};
