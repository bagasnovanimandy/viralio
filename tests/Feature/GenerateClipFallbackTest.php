<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reframer;
use App\Contracts\VideoProcessor;
use App\Enums\ClipStatus;
use App\Exceptions\ReframeException;
use App\Jobs\GenerateClipJob;
use App\Models\Video;
use App\Support\StoragePaths;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class GenerateClipFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_falls_back_to_blur_pad_when_reframing_fails(): void
    {
        $video = Video::factory()->create(['video_path' => 'videos/1/source.mp4']);
        $highlight = $video->highlights()->create([
            'title' => 'Clip', 'reason' => 'x',
            'start_time' => '00:00:10', 'end_time' => '00:00:40',
            'start_seconds' => 10, 'end_seconds' => 40, 'score' => 90,
        ]);
        $clip = $video->clips()->create([
            'video_highlight_id' => $highlight->id,
            'title' => 'Clip', 'score' => 90, 'status' => ClipStatus::Pending,
        ]);

        $rawPath = StoragePaths::clipRaw($video->id, $clip->id);
        $verticalPath = StoragePaths::clipVertical($video->id, $clip->id);

        $processor = Mockery::mock(VideoProcessor::class);
        $processor->shouldReceive('generateClip')->once()->andReturn($rawPath);
        // The fallback path: cropVertical must be called once.
        $processor->shouldReceive('cropVertical')->once()->with($rawPath, $verticalPath, Mockery::any())->andReturn($verticalPath);
        $this->app->instance(VideoProcessor::class, $processor);

        $reframer = Mockery::mock(Reframer::class);
        $reframer->shouldReceive('isEnabled')->andReturn(true);
        $reframer->shouldReceive('reframe')->once()->andThrow(ReframeException::because('speaker tool exploded'));
        $this->app->instance(Reframer::class, $reframer);

        GenerateClipJob::dispatchSync($clip->id);

        $this->assertSame($verticalPath, $clip->fresh()->video_path);
        $this->assertDatabaseHas('processing_logs', [
            'video_id' => $video->id,
            'generated_clip_id' => $clip->id,
            'step' => 'generate_clip',
            'status' => 'info',
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
