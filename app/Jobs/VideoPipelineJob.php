<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\LogStatus;
use App\Enums\ProcessingStep;
use App\Enums\VideoStatus;
use App\Jobs\Middleware\ApplySettings;
use App\Models\QueueHistory;
use App\Models\Video;
use App\Services\Logging\ProcessingLogger;
use Closure;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Base for every video-scoped pipeline job. Centralizes queue configuration,
 * queue-history bookkeeping, structured logging, and failure handling so each
 * concrete step stays focused on its single responsibility.
 */
abstract class VideoPipelineJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout;

    public function __construct(public readonly int $videoId)
    {
        $this->tries = (int) config('viralio.queue.tries', 3);
        $this->timeout = (int) config('viralio.queue.timeout', 3600);
        $this->onConnection(config('viralio.queue.connection'));
        $this->onQueue(config('viralio.queue.name'));
    }

    public function backoff(): int
    {
        return (int) config('viralio.queue.backoff', 30);
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [app(ApplySettings::class)];
    }

    abstract protected function step(): ProcessingStep;

    /**
     * The status a video should carry while this step runs.
     */
    abstract protected function runningStatus(): ?VideoStatus;

    /**
     * Wrap the actual work with history + logging. Concrete jobs call this from
     * their `handle()` after resolving their own dependencies.
     *
     * @param  Closure(Video, ProcessingLogger): void  $work
     */
    protected function process(ProcessingLogger $logger, Closure $work): void
    {
        $video = Video::query()->find($this->videoId);

        if ($video === null) {
            return;
        }

        if ($this->runningStatus() !== null) {
            $video->status = $this->runningStatus();
            $video->save();
        }

        $history = $this->startHistory($video);

        try {
            $logger->started($video, $this->step(), $this->step()->label().' started');

            $work($video, $logger);

            $logger->finished($video, $this->step(), $this->step()->label().' finished');
            $this->finishHistory($history, LogStatus::Finished);
        } catch (Throwable $e) {
            $this->finishHistory($history, LogStatus::Failed, $e);

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $video = Video::query()->find($this->videoId);

        if ($video === null) {
            return;
        }

        $video->status = VideoStatus::Failed;
        $video->error_message = $exception->getMessage();
        $video->processing_completed_at = now();
        $video->save();

        app(ProcessingLogger::class)->failed(
            $video,
            $this->step(),
            $this->step()->label().' failed: '.$exception->getMessage(),
            ['exception' => $exception::class],
        );
    }

    private function startHistory(Video $video): QueueHistory
    {
        return QueueHistory::query()->create([
            'video_id' => $video->id,
            'job_class' => static::class,
            'queue' => $this->queue ?? config('viralio.queue.name'),
            'status' => LogStatus::Started->value,
            'attempts' => $this->attempts(),
            'started_at' => now(),
        ]);
    }

    private function finishHistory(QueueHistory $history, LogStatus $status, ?Throwable $e = null): void
    {
        $history->update([
            'status' => $status->value,
            'attempts' => $this->attempts(),
            'finished_at' => now(),
            'exception' => $e?->getMessage(),
        ]);
    }
}
