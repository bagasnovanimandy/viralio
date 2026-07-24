<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Enums\VideoStatus;
use App\Events\VideoProcessingStarted;
use App\Jobs\AnalyzeHighlightJob;
use App\Jobs\DownloadYoutubeJob;
use App\Jobs\ExtractAudioJob;
use App\Jobs\TranscribeAudioJob;
use App\Models\Video;
use Illuminate\Support\Facades\Bus;

/**
 * Dispatches (or re-dispatches) the full processing chain for a video. Shared by
 * initial creation and by manual reprocessing/retries so the flow lives in one place.
 */
final class StartProcessingAction
{
    public function execute(Video $video): Video
    {
        // Reset processing state so a retry starts clean.
        $video->forceFill([
            'status' => VideoStatus::Pending,
            'error_message' => null,
            'processing_started_at' => null,
            'processing_completed_at' => null,
        ])->save();

        VideoProcessingStarted::dispatch($video->id);

        Bus::chain([
            new DownloadYoutubeJob($video->id),
            new ExtractAudioJob($video->id),
            new TranscribeAudioJob($video->id),
            new AnalyzeHighlightJob($video->id),
        ])->onQueue(config('viralio.queue.name'))->dispatch();

        return $video;
    }
}
