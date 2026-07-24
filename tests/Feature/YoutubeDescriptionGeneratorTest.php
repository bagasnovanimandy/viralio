<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\GeminiClientContract;
use App\Exceptions\GeminiException;
use App\Models\GeneratedClip;
use App\Models\Video;
use App\Models\VideoHighlight;
use App\Models\VideoTranscript;
use App\Services\Youtube\YoutubeDescriptionGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class YoutubeDescriptionGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private function clipWithTranscript(): GeneratedClip
    {
        $video = Video::factory()->create(['title' => 'The Big Interview', 'channel' => 'Acme']);

        $highlight = VideoHighlight::query()->create([
            'video_id' => $video->id,
            'title' => 'The turning point',
            'reason' => 'A surprising confession',
            'hook_summary' => 'He admits the truth',
            'category' => 'Interview',
            'start_time' => '00:00:10',
            'end_time' => '00:00:40',
            'start_seconds' => 10,
            'end_seconds' => 40,
            'score' => 90,
        ]);

        $video->transcript()->save(new VideoTranscript([
            'provider' => 'whisper',
            'language' => 'en',
            'text' => 'full text',
            'segments' => [
                ['start' => 0.0, 'end' => 9.0, 'text' => 'intro that is outside the window'],
                ['start' => 12.0, 'end' => 20.0, 'text' => 'this is inside the clip'],
                ['start' => 25.0, 'end' => 38.0, 'text' => 'and this too'],
                ['start' => 60.0, 'end' => 65.0, 'text' => 'way after the window'],
            ],
        ]));

        return GeneratedClip::factory()->create([
            'video_id' => $video->id,
            'video_highlight_id' => $highlight->id,
            'title' => 'The turning point',
        ]);
    }

    public function test_it_generates_a_description_from_the_transcript_window(): void
    {
        $clip = $this->clipWithTranscript();

        $captured = null;
        $mock = Mockery::mock(GeminiClientContract::class);
        $mock->shouldReceive('generateJson')
            ->once()
            ->andReturnUsing(function (string $prompt) use (&$captured): array {
                $captured = $prompt;

                return ['description' => "A shocking confession.\n\n#shorts #interview"];
            });
        $this->app->instance(GeminiClientContract::class, $mock);

        $result = app(YoutubeDescriptionGenerator::class)->generate($clip);

        $this->assertStringContainsString('#shorts', $result);
        // Prompt includes in-window transcript, excludes out-of-window lines.
        $this->assertStringContainsString('this is inside the clip', (string) $captured);
        $this->assertStringContainsString('and this too', (string) $captured);
        $this->assertStringNotContainsString('way after the window', (string) $captured);
        $this->assertStringContainsString('The Big Interview', (string) $captured);
    }

    public function test_it_works_without_a_transcript(): void
    {
        $clip = GeneratedClip::factory()->create(['title' => 'No transcript clip']);

        $mock = Mockery::mock(GeminiClientContract::class);
        $mock->shouldReceive('generateJson')->once()->andReturn(['description' => 'Fallback desc #shorts']);
        $this->app->instance(GeminiClientContract::class, $mock);

        $this->assertSame('Fallback desc #shorts', app(YoutubeDescriptionGenerator::class)->generate($clip));
    }

    public function test_it_throws_when_the_model_returns_no_description(): void
    {
        $clip = GeneratedClip::factory()->create();

        $mock = Mockery::mock(GeminiClientContract::class);
        $mock->shouldReceive('generateJson')->once()->andReturn(['something_else' => 'x']);
        $this->app->instance(GeminiClientContract::class, $mock);

        $this->expectException(GeminiException::class);

        app(YoutubeDescriptionGenerator::class)->generate($clip);
    }
}
