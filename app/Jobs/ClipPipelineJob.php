<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ClipStatus;
use App\Enums\LogStatus;
use App\Enums\ProcessingStep;
use App\Jobs\Middleware\ApplySettings;
use App\Models\GeneratedClip;
use App\Services\Logging\ProcessingLogger;
use Closure;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Base for per-clip pipeline steps. Batchable so many clips process in parallel
 * while each remains independently retryable.
 */
abstract class ClipPipelineJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout;

    public function __construct(public readonly int $clipId)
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
     * @param  Closure(GeneratedClip, ProcessingLogger): void  $work
     */
    protected function process(ProcessingLogger $logger, Closure $work): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $clip = GeneratedClip::query()->with('video', 'highlight')->find($this->clipId);

        if ($clip === null || $clip->video === null) {
            return;
        }

        $clip->status = ClipStatus::Processing;
        $clip->save();

        $startedAt = hrtime(true);

        try {
            $logger->record($clip->video, $this->step(), LogStatus::Started, "{$this->step()->label()} started", ['clip' => $clip->id], $clip);

            $work($clip, $logger);

            $logger->record($clip->video, $this->step(), LogStatus::Finished, "{$this->step()->label()} finished", ['clip' => $clip->id], $clip);
        } catch (Throwable $e) {
            $logger->record($clip->video, $this->step(), LogStatus::Failed, "{$this->step()->label()} failed: {$e->getMessage()}", ['clip' => $clip->id], $clip);

            throw $e;
        } finally {
            $clip->processing_time = (int) ((hrtime(true) - $startedAt) / 1_000_000)
                + (int) ($clip->processing_time ?? 0);
            $clip->save();
        }
    }

    public function failed(Throwable $exception): void
    {
        $clip = GeneratedClip::query()->find($this->clipId);

        if ($clip === null) {
            return;
        }

        $clip->status = ClipStatus::Failed;
        $clip->error_message = $exception->getMessage();
        $clip->save();
    }
}
