<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Video\CreateVideoAction;
use App\Enums\VideoStatus;
use App\Exceptions\VideoValidationException;
use App\Jobs\AnalyzeHighlightJob;
use App\Jobs\DownloadYoutubeJob;
use App\Jobs\ExtractAudioJob;
use App\Jobs\TranscribeAudioJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class CreateVideoActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_video_and_dispatches_the_pipeline(): void
    {
        Bus::fake();

        $video = app(CreateVideoAction::class)->execute('https://youtu.be/dQw4w9WgXcQ');

        $this->assertDatabaseHas('videos', [
            'id' => $video->id,
            'youtube_id' => 'dQw4w9WgXcQ',
            'status' => VideoStatus::Pending->value,
        ]);

        Bus::assertChained([
            DownloadYoutubeJob::class,
            ExtractAudioJob::class,
            TranscribeAudioJob::class,
            AnalyzeHighlightJob::class,
        ]);
    }

    public function test_it_rejects_an_invalid_url(): void
    {
        Bus::fake();

        $this->expectException(VideoValidationException::class);

        app(CreateVideoAction::class)->execute('https://vimeo.com/123');
    }
}
