<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\Reframer;
use App\Contracts\VideoProcessor;
use App\Enums\LogStatus;
use App\Enums\ProcessingStep;
use App\Exceptions\FfmpegException;
use App\Exceptions\ReframeException;
use App\Models\GeneratedClip;
use App\Repositories\Contracts\ClipRepositoryInterface;
use App\Services\Logging\ProcessingLogger;
use App\Support\StoragePaths;

/**
 * Cuts the highlight segment from the source and reframes it to 9:16 vertical,
 * following the active speaker. Falls back to a blurred-pad crop when speaker
 * reframing is disabled or fails, so a clip always renders.
 */
final class GenerateClipJob extends ClipPipelineJob
{
    protected function step(): ProcessingStep
    {
        return ProcessingStep::GenerateClip;
    }

    public function handle(
        VideoProcessor $processor,
        Reframer $reframer,
        ClipRepositoryInterface $clips,
        ProcessingLogger $logger,
    ): void {
        $this->process($logger, function (GeneratedClip $clip, ProcessingLogger $logger) use ($processor, $reframer, $clips): void {
            $video = $clip->video;
            $highlight = $clip->highlight;

            if ($video?->video_path === null || $highlight === null) {
                throw FfmpegException::because('Cannot generate clip: missing source or highlight.', ['clip' => $clip->id]);
            }

            $resolution = (string) config('viralio.clips.resolution');

            $rawPath = StoragePaths::clipRaw($video->id, $clip->id);
            $processor->generateClip(
                $video->video_path,
                $highlight->start_seconds,
                $highlight->durationSeconds(),
                $rawPath,
            );

            $verticalPath = StoragePaths::clipVertical($video->id, $clip->id);
            $this->reframe($reframer, $processor, $logger, $clip, $rawPath, $verticalPath, $resolution);

            // The vertical render is the working clip until subtitles are burned in.
            $clips->update($clip, [
                'video_path' => $verticalPath,
                'duration' => $highlight->durationSeconds(),
                'resolution' => $resolution,
            ]);
        });
    }

    /**
     * Speaker-aware crop with automatic blurred-pad fallback.
     */
    private function reframe(
        Reframer $reframer,
        VideoProcessor $processor,
        ProcessingLogger $logger,
        GeneratedClip $clip,
        string $rawPath,
        string $verticalPath,
        string $resolution,
    ): void {
        if (! $reframer->isEnabled()) {
            $processor->cropVertical($rawPath, $verticalPath, $resolution);

            return;
        }

        try {
            $reframer->reframe($rawPath, $verticalPath, $resolution);
        } catch (ReframeException $e) {
            $logger->record(
                $clip->video,
                $this->step(),
                LogStatus::Info,
                'Speaker reframing unavailable, using blurred-pad fallback.',
                ['clip' => $clip->id, 'reason' => $e->getMessage()],
                $clip,
            );

            $processor->cropVertical($rawPath, $verticalPath, $resolution);
        }
    }
}
