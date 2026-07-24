<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\VideoProcessor;
use App\DTO\TranscriptSegmentData;
use App\Enums\LogStatus;
use App\Enums\ProcessingStep;
use App\Models\GeneratedClip;
use App\Repositories\Contracts\ClipRepositoryInterface;
use App\Services\Logging\ProcessingLogger;
use App\Services\Subtitle\SubtitleGenerator;
use App\Support\StoragePaths;

/**
 * Builds an SRT from the transcript window and burns it into the vertical clip.
 * If there is no transcript coverage the clip is left as-is (non-fatal).
 */
final class GenerateSubtitleJob extends ClipPipelineJob
{
    protected function step(): ProcessingStep
    {
        return ProcessingStep::GenerateSubtitle;
    }

    public function handle(
        SubtitleGenerator $subtitles,
        VideoProcessor $processor,
        ClipRepositoryInterface $clips,
        ProcessingLogger $logger,
    ): void {
        $this->process($logger, function (GeneratedClip $clip) use ($subtitles, $processor, $clips, $logger): void {
            $video = $clip->video;
            $highlight = $clip->highlight;

            if ($clip->video_path === null || $highlight === null) {
                return;
            }

            $rawSegments = $video?->transcript?->segments;

            $segments = array_map(
                static fn (array $s): TranscriptSegmentData => TranscriptSegmentData::fromArray($s),
                is_array($rawSegments) ? $rawSegments : [],
            );

            $subtitlePath = $subtitles->generateForClip(
                $segments,
                $highlight->start_seconds,
                $highlight->end_seconds,
                StoragePaths::subtitle($video->id, $clip->id),
            );

            if ($subtitlePath === null) {
                $logger->record($video, $this->step(), LogStatus::Info, 'No subtitle segments in clip window; skipping burn-in.', ['clip' => $clip->id], $clip);

                return;
            }

            $finalPath = StoragePaths::clipFinal($video->id, $clip->id);
            $processor->burnSubtitle($clip->video_path, $subtitlePath, $finalPath);

            $clips->update($clip, [
                'subtitle_path' => $subtitlePath,
                'video_path' => $finalPath,
            ]);
        });
    }
}
