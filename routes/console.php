<?php

declare(strict_types=1);

use App\Enums\YoutubeAccountStatus;
use App\Jobs\RefreshYoutubeTokenJob;
use App\Jobs\SyncYoutubeAnalyticsJob;
use App\Models\ProcessingLog;
use App\Models\QueueHistory;
use App\Models\YoutubeAccount;
use Illuminate\Support\Facades\Schedule;

// Keep Horizon metrics fresh.
Schedule::command('horizon:snapshot')->everyFiveMinutes();

// Prune old bookkeeping so the tables stay lean.
Schedule::call(function (): void {
    QueueHistory::query()->where('created_at', '<', now()->subDays(30))->delete();
    ProcessingLog::query()->where('created_at', '<', now()->subDays(30))->delete();
})->daily()->name('viralio:prune-logs')->withoutOverlapping();

// Refresh YouTube analytics hourly for every connected channel (queued).
Schedule::call(function (): void {
    YoutubeAccount::query()
        ->where('status', YoutubeAccountStatus::Connected->value)
        ->each(fn (YoutubeAccount $account) => SyncYoutubeAnalyticsJob::dispatch($account->id));
})->hourly()->name('youtube:sync-analytics')->withoutOverlapping();

// Safety-net token refresh for accounts whose access token expires within the hour.
Schedule::call(function (): void {
    YoutubeAccount::query()
        ->where('status', YoutubeAccountStatus::Connected->value)
        ->whereNotNull('refresh_token')
        ->where('expires_at', '<', now()->addHour())
        ->each(fn (YoutubeAccount $account) => RefreshYoutubeTokenJob::dispatch($account->id));
})->hourly()->name('youtube:refresh-tokens')->withoutOverlapping();
