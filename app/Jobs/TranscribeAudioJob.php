<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\TranscriptionInterface;
use App\Enums\ProcessingStep;
use App\Enums\VideoStatus;
use App\Exceptions\TranscriptionException;
use App\Models\Video;
use App\Services\Logging\ProcessingLogger;

final class TranscribeAudioJob extends VideoPipelineJob
{
    protected function step(): ProcessingStep
    {
        return ProcessingStep::Transcribe;
    }

    protected function runningStatus(): ?VideoStatus
    {
        return VideoStatus::Transcribing;
    }

    public function handle(
        TranscriptionInterface $transcriber,
        ProcessingLogger $logger,
    ): void {
        $this->process($logger, function (Video $video) use ($transcriber, $logger): void {
            if ($video->audio_path === null) {
                throw TranscriptionException::because('Cannot transcribe: no audio path.', ['video' => $video->id]);
            }

            $transcript = $transcriber->transcribe($video->audio_path);

            $video->transcript()->updateOrCreate(
                ['video_id' => $video->id],
                [
                    'provider' => $transcript->provider->value,
                    'language' => $transcript->language,
                    'text' => $transcript->text,
                    'segments' => $transcript->segmentsToArray(),
                ],
            );

            $logger->info($video, $this->step(), 'Transcript stored', [
                'segments' => count($transcript->segments),
                'language' => $transcript->language,
            ]);
        });
    }
}
