<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ClipStatus;
use App\Models\GeneratedClip;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GeneratedClip>
 */
class GeneratedClipFactory extends Factory
{
    protected $model = GeneratedClip::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'title' => $this->faker->sentence(4),
            'score' => $this->faker->numberBetween(60, 100),
            'reason' => $this->faker->sentence(),
            'duration' => $this->faker->numberBetween(15, 60),
            'resolution' => '1080x1920',
            'status' => ClipStatus::Completed,
        ];
    }
}
