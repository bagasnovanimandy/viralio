<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\YoutubeAccountStatus;
use App\Models\YoutubeAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<YoutubeAccount>
 */
class YoutubeAccountFactory extends Factory
{
    protected $model = YoutubeAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'channel_id' => 'UC'.$this->faker->unique()->bothify('#####??????#####??'),
            'channel_name' => $this->faker->userName(),
            'channel_thumbnail' => $this->faker->imageUrl(88, 88),
            'access_token' => 'ya29.'.$this->faker->sha256(),
            'refresh_token' => '1//'.$this->faker->sha256(),
            'expires_at' => now()->addHour(),
            'scopes' => config('youtube.scopes'),
            'status' => YoutubeAccountStatus::Connected,
        ];
    }

    public function expired(): self
    {
        return $this->state(fn (): array => ['expires_at' => now()->subHour()]);
    }

    public function reconnectRequired(): self
    {
        return $this->state(fn (): array => ['status' => YoutubeAccountStatus::ReconnectRequired]);
    }
}
