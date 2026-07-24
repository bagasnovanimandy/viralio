<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\DTO\YoutubeUploadRequestData;
use App\Jobs\UploadYoutubeVideoJob;
use App\Models\GeneratedClip;
use App\Models\UploadJob;
use App\Models\YoutubeAccount;
use App\Repositories\Contracts\UploadRepositoryInterface;
use Illuminate\Support\Carbon;

/**
 * Creates an upload job and pushes it onto the queue — immediately, or delayed
 * to a scheduled publish time using the queue's own delay (no cron).
 */
final class UploadSchedulerService
{
    public function __construct(private readonly UploadRepositoryInterface $uploads) {}

    public function schedule(
        GeneratedClip $clip,
        YoutubeAccount $account,
        YoutubeUploadRequestData $request,
        ?Carbon $scheduledAt = null,
    ): UploadJob {
        // A schedule in the past (or none) means "upload now".
        $delayUntil = $scheduledAt !== null && $scheduledAt->isFuture() ? $scheduledAt : null;

        $job = $this->uploads->createJob($clip, $account, $request, $delayUntil);

        $this->dispatch($job, $delayUntil);

        return $job;
    }

    /**
     * (Re)dispatch an existing upload job — used by retry.
     */
    public function dispatch(UploadJob $job, ?Carbon $delayUntil = null): void
    {
        $pending = UploadYoutubeVideoJob::dispatch($job->id);

        if ($delayUntil !== null) {
            $pending->delay($delayUntil);
        }
    }
}
