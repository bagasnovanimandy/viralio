<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ClipStatus;
use App\Enums\ProcessingStep;
use App\Enums\VideoStatus;
use App\Events\VideoProcessingCompleted;
use App\Models\Video;
use App\Services\Logging\ProcessingLogger;

/**
 * Terminal step: reconciles the video status from its clip outcomes and
 * announces completion.
 */
final class FinishVideoJob extends VideoPipelineJob
{
    protected function step(): ProcessingStep
    {
        return ProcessingStep::Finish;
    }

    protected function runningStatus(): ?VideoStatus
    {
        return null;
    }

    public function handle(ProcessingLogger $logger): void
    {
        $this->process($logger, function (Video $video) use ($logger): void {
            $completed = $video->clips()->where('status', ClipStatus::Completed->value)->count();
            $total = $video->clips()->count();

            $video->status = $completed > 0 || $total === 0 ? VideoStatus::Completed : VideoStatus::Failed;
            $video->processing_completed_at = now();

            if ($video->status === VideoStatus::Failed) {
                $video->error_message = 'No clips were generated successfully.';
            }

            $video->save();

            $logger->info($video, $this->step(), 'Processing finished', [
                'clips_completed' => $completed,
                'clips_total' => $total,
            ]);

            VideoProcessingCompleted::dispatch($video->id, $completed, $total);
        });
    }
}
