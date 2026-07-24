<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UploadStatus;
use App\Models\GeneratedClip;
use App\Models\UploadJob;
use App\Models\YoutubeAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UploadJob>
 */
class UploadJobFactory extends Factory
{
    protected $model = UploadJob::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'generated_clip_id' => GeneratedClip::factory(),
            'youtube_account_id' => YoutubeAccount::factory(),
            'status' => UploadStatus::Waiting,
            'progress' => 0,
            'attempts' => 0,
            'scheduled_at' => null,
            'published_at' => null,
        ];
    }

    public function failed(): self
    {
        return $this->state(fn (): array => [
            'status' => UploadStatus::Failed,
            'error_message' => 'Upload failed.',
        ]);
    }

    public function published(): self
    {
        return $this->state(fn (): array => [
            'status' => UploadStatus::Published,
            'progress' => 100,
            'published_at' => now(),
        ]);
    }
}
