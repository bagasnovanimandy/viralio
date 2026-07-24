<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\YoutubeDownloader;
use App\Enums\ProcessingStep;
use App\Enums\VideoStatus;
use App\Models\Video;
use App\Repositories\Contracts\VideoRepositoryInterface;
use App\Services\Logging\ProcessingLogger;
use App\Support\StoragePaths;

final class DownloadYoutubeJob extends VideoPipelineJob
{
    protected function step(): ProcessingStep
    {
        return ProcessingStep::Download;
    }

    protected function runningStatus(): ?VideoStatus
    {
        return VideoStatus::Downloading;
    }

    public function handle(
        YoutubeDownloader $downloader,
        VideoRepositoryInterface $videos,
        ProcessingLogger $logger,
    ): void {
        $this->process($logger, function (Video $video) use ($downloader, $videos, $logger): void {
            $metadata = $downloader->getMetadata($video->youtube_url);
            $logger->info($video, $this->step(), 'Metadata fetched', ['youtube_id' => $metadata->youtubeId]);

            $path = $downloader->download($video->youtube_url, StoragePaths::source($video->id));

            $videos->update($video, [
                ...$metadata->toArray(),
                'video_path' => $path,
                'metadata' => $metadata->raw,
            ]);
        });
    }
}
