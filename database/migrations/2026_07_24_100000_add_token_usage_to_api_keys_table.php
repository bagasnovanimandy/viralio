<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            // Cumulative token usage, captured from Gemini's usageMetadata, used
            // for cost estimation (billing is per token, not per request).
            $table->unsignedBigInteger('prompt_tokens')->default(0)->after('usage_count');
            $table->unsignedBigInteger('completion_tokens')->default(0)->after('prompt_tokens');
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropColumn(['prompt_tokens', 'completion_tokens']);
        });
    }
};
