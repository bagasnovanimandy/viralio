<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\VideoProcessingCompleted;
use Psr\Log\LoggerInterface;

/**
 * Seam for post-processing side effects (notifications, webhooks, auto-publish).
 * For now it records a concise completion summary.
 */
final class LogVideoCompletion
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public function handle(VideoProcessingCompleted $event): void
    {
        $this->logger->info('Video processing completed', [
            'video_id' => $event->videoId,
            'clips_completed' => $event->clipsCompleted,
            'clips_total' => $event->clipsTotal,
        ]);
    }
}
