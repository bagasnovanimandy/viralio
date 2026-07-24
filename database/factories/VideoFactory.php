<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\VideoStatus;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    protected $model = Video::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $id = $this->faker->regexify('[A-Za-z0-9_-]{11}');

        return [
            'youtube_url' => "https://www.youtube.com/watch?v={$id}",
            'youtube_id' => $id,
            'title' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'channel' => $this->faker->userName(),
            'duration' => $this->faker->numberBetween(300, 3600),
            'thumbnail_url' => $this->faker->imageUrl(),
            'status' => VideoStatus::Pending,
        ];
    }
}
