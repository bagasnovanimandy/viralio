<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTO\YoutubeUploadRequestData;
use App\DTO\YoutubeUploadResultData;
use App\Enums\UploadStatus;
use App\Models\GeneratedClip;
use App\Models\UploadJob;
use App\Models\YoutubeAccount;
use App\Models\YoutubeUpload;
use Illuminate\Support\Carbon;

interface UploadRepositoryInterface
{
    public function createJob(
        GeneratedClip $clip,
        YoutubeAccount $account,
        YoutubeUploadRequestData $request,
        ?Carbon $scheduledAt,
    ): UploadJob;

    public function markStatus(UploadJob $job, UploadStatus $status, ?string $error = null): UploadJob;

    public function updateProgress(UploadJob $job, int $progress): UploadJob;

    /**
     * Persist the YouTube video record produced by a successful upload.
     */
    public function recordUpload(UploadJob $job, YoutubeUploadResultData $result, YoutubeUploadRequestData $request, ?int $duration): YoutubeUpload;
}
