<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\VideoProcessor;
use App\Enums\ClipStatus;
use App\Enums\ProcessingStep;
use App\Models\GeneratedClip;
use App\Repositories\Contracts\ClipRepositoryInterface;
use App\Services\Logging\ProcessingLogger;
use App\Support\StoragePaths;

/**
 * Grabs a thumbnail from the finished clip and marks it completed.
 */
final class GenerateThumbnailJob extends ClipPipelineJob
{
    protected function step(): ProcessingStep
    {
        return ProcessingStep::GenerateThumbnail;
    }

    public function handle(
        VideoProcessor $processor,
        ClipRepositoryInterface $clips,
        ProcessingLogger $logger,
    ): void {
        $this->process($logger, function (GeneratedClip $clip) use ($processor, $clips): void {
            if ($clip->video_path === null || $clip->video === null) {
                return;
            }

            $thumbnailPath = StoragePaths::thumbnail($clip->video->id, $clip->id);
            $processor->generateThumbnail($clip->video_path, $thumbnailPath, 1);

            $clips->update($clip, ['thumbnail_path' => $thumbnailPath]);
            $clips->markStatus($clip, ClipStatus::Completed);
        });
    }
}
