<?php

declare(strict_types=1);

use App\Enums\YoutubeAccountStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel_id')->unique();
            $table->string('channel_name');
            $table->string('channel_thumbnail')->nullable();
            // Tokens are encrypted at rest via the model's attribute casts, so the
            // column must hold the (longer) ciphertext.
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('scopes')->nullable();
            $table->string('status')->default(YoutubeAccountStatus::Connected->value)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_accounts');
    }
};
