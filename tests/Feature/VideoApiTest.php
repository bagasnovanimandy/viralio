<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VideoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_requires_authentication(): void
    {
        $this->postJson('/api/videos', ['youtube_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertUnauthorized();
    }

    public function test_it_creates_a_video_via_the_api(): void
    {
        Bus::fake();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/videos', ['youtube_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertCreated()
            ->assertJsonPath('data.youtube_id', 'dQw4w9WgXcQ')
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseCount('videos', 1);
    }

    public function test_it_validates_the_url(): void
    {
        Bus::fake();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/videos', ['youtube_url' => 'https://vimeo.com/1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('youtube_url');
    }

    public function test_it_shows_a_video_with_clips(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $video = Video::factory()->create();

        $this->getJson("/api/videos/{$video->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $video->id);
    }
}
