<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\UploadJob;
use App\Models\YoutubeUpload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<YoutubeUpload>
 */
class YoutubeUploadFactory extends Factory
{
    protected $model = YoutubeUpload::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $videoId = $this->faker->unique()->bothify('???########?');

        return [
            'upload_job_id' => UploadJob::factory(),
            'youtube_video_id' => $videoId,
            'youtube_url' => "https://www.youtube.com/watch?v={$videoId}",
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'tags' => $this->faker->words(3),
            'privacy_status' => 'private',
            'category' => '22',
            'duration' => $this->faker->numberBetween(15, 60),
            'views' => $this->faker->numberBetween(0, 100000),
            'likes' => $this->faker->numberBetween(0, 5000),
            'comments' => $this->faker->numberBetween(0, 500),
            'favorites' => 0,
            'published_at' => now(),
            'uploaded_at' => now(),
        ];
    }
}
