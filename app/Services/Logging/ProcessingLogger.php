<?php

declare(strict_types=1);

namespace App\Services\Logging;

use App\Enums\LogStatus;
use App\Enums\ProcessingStep;
use App\Models\GeneratedClip;
use App\Models\ProcessingLog;
use App\Models\Video;
use Psr\Log\LoggerInterface;

/**
 * Single entry point for pipeline logging: persists a ProcessingLog row and
 * mirrors the entry to the application log channel.
 */
final class ProcessingLogger
{
    public function __construct(private readonly LoggerInterface $logger) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function started(Video $video, ProcessingStep $step, string $message, array $context = []): ProcessingLog
    {
        return $this->record($video, $step, LogStatus::Started, $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function finished(Video $video, ProcessingStep $step, string $message, array $context = []): ProcessingLog
    {
        return $this->record($video, $step, LogStatus::Finished, $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function info(Video $video, ProcessingStep $step, string $message, array $context = []): ProcessingLog
    {
        return $this->record($video, $step, LogStatus::Info, $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function failed(Video $video, ProcessingStep $step, string $message, array $context = []): ProcessingLog
    {
        return $this->record($video, $step, LogStatus::Failed, $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function record(
        Video $video,
        ProcessingStep $step,
        LogStatus $status,
        string $message,
        array $context = [],
        ?GeneratedClip $clip = null,
    ): ProcessingLog {
        $log = ProcessingLog::query()->create([
            'video_id' => $video->id,
            'generated_clip_id' => $clip?->id,
            'step' => $step,
            'status' => $status,
            'message' => $message,
            'context' => $context === [] ? null : $context,
        ]);

        $this->logger->log(
            $status === LogStatus::Failed ? 'error' : 'info',
            sprintf('[video:%d] %s: %s', $video->id, $step->value, $message),
            $context,
        );

        return $log;
    }
}
