<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\VideoProcessor;
use App\Enums\ProcessingStep;
use App\Enums\VideoStatus;
use App\Exceptions\FfmpegException;
use App\Models\Video;
use App\Repositories\Contracts\VideoRepositoryInterface;
use App\Services\Logging\ProcessingLogger;
use App\Support\StoragePaths;

final class ExtractAudioJob extends VideoPipelineJob
{
    protected function step(): ProcessingStep
    {
        return ProcessingStep::ExtractAudio;
    }

    protected function runningStatus(): ?VideoStatus
    {
        return VideoStatus::ExtractingAudio;
    }

    public function handle(
        VideoProcessor $processor,
        VideoRepositoryInterface $videos,
        ProcessingLogger $logger,
    ): void {
        $this->process($logger, function (Video $video) use ($processor, $videos): void {
            if ($video->video_path === null) {
                throw FfmpegException::because('Cannot extract audio: no source video path.', ['video' => $video->id]);
            }

            $audioPath = $processor->extractAudio($video->video_path, StoragePaths::audio($video->id));

            $videos->update($video, ['audio_path' => $audioPath]);
        });
    }
}
