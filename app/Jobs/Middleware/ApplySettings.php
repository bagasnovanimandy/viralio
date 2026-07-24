<?php

declare(strict_types=1);

namespace App\Jobs\Middleware;

use App\Repositories\Contracts\SettingsRepositoryInterface;
use Closure;

/**
 * Applies the DB-stored settings onto runtime config before a job runs, so the
 * pipeline honours values changed in the Settings UI (clip count, durations,
 * subtitle style, etc.). Runs per job in the worker, reading the shared cache,
 * so changes take effect on the next dispatched job without a worker restart.
 */
final class ApplySettings
{
    public function __construct(private readonly SettingsRepositoryInterface $settings) {}

    public function handle(object $job, Closure $next): mixed
    {
        $this->settings->applyToConfig();

        return $next($job);
    }
}
