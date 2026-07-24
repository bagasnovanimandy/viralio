<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Jobs\Middleware\ApplySettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Base for every YouTube-scoped queue job. Centralizes the queue configuration
 * (connection/queue/tries/backoff/timeout) and the settings-overlay middleware
 * so the concrete jobs stay focused on their single responsibility.
 *
 * Concrete jobs call parent::__construct() from their own constructor.
 */
abstract class UploadPipelineJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout;

    public function __construct()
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
}
