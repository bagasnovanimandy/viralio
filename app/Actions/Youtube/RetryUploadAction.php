<?php

declare(strict_types=1);

namespace App\Actions\Youtube;

use App\Enums\UploadStatus;
use App\Models\UploadJob;
use App\Repositories\Contracts\UploadRepositoryInterface;
use App\Services\Youtube\UploadSchedulerService;

/**
 * Re-queues an existing (failed/cancelled) upload job without creating a new one,
 * preserving the original metadata draft and history.
 */
final class RetryUploadAction
{
    public function __construct(
        private readonly UploadRepositoryInterface $uploads,
        private readonly UploadSchedulerService $scheduler,
    ) {}

    public function execute(UploadJob $job): UploadJob
    {
        $this->uploads->updateProgress($job, 0);
        $this->uploads->markStatus($job, UploadStatus::Waiting);

        $this->scheduler->dispatch($job);

        return $job->refresh();
    }
}
