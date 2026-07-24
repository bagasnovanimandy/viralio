<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\YoutubeDownloader;
use App\DTO\VideoMetadataData;
use App\Enums\VideoStatus;
use App\Jobs\DownloadYoutubeJob;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class DownloadYoutubeJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_metadata_and_records_history(): void
    {
        $video = Video::factory()->create([
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'status' => VideoStatus::Pending,
        ]);

        $mock = Mockery::mock(YoutubeDownloader::class);
        $mock->shouldReceive('getMetadata')->once()->andReturn(new VideoMetadataData(
            youtubeId: 'dQw4w9WgXcQ',
            title: 'Test Title',
            description: 'Desc',
            channel: 'Test Channel',
            duration: 200,
            thumbnailUrl: 'https://img/thumb.jpg',
            raw: ['id' => 'dQw4w9WgXcQ'],
        ));
        $mock->shouldReceive('download')->once()->andReturn('videos/'.$video->id.'/source.mp4');

        $this->app->instance(YoutubeDownloader::class, $mock);

        DownloadYoutubeJob::dispatchSync($video->id);

        $video->refresh();
        $this->assertSame('Test Title', $video->title);
        $this->assertSame('Test Channel', $video->channel);
        $this->assertSame('videos/'.$video->id.'/source.mp4', $video->video_path);

        $this->assertDatabaseHas('queue_histories', [
            'video_id' => $video->id,
            'job_class' => DownloadYoutubeJob::class,
            'status' => 'finished',
        ]);
        $this->assertDatabaseHas('processing_logs', [
            'video_id' => $video->id,
            'step' => 'download',
            'status' => 'finished',
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
