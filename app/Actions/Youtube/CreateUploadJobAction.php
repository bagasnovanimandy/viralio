<?php

declare(strict_types=1);

namespace App\Actions\Youtube;

use App\DTO\YoutubeUploadRequestData;
use App\Enums\ClipStatus;
use App\Exceptions\YoutubeApiException;
use App\Models\GeneratedClip;
use App\Models\UploadJob;
use App\Models\YoutubeAccount;
use App\Services\Youtube\UploadSchedulerService;
use Illuminate\Support\Carbon;

/**
 * Validates that a clip can be published to the chosen channel, then hands off
 * to the scheduler which creates the job row and queues the upload.
 */
final class CreateUploadJobAction
{
    public function __construct(private readonly UploadSchedulerService $scheduler) {}

    public function execute(
        GeneratedClip $clip,
        YoutubeAccount $account,
        YoutubeUploadRequestData $request,
        ?Carbon $scheduledAt = null,
    ): UploadJob {
        if ($clip->status !== ClipStatus::Completed || blank($clip->video_path)) {
            throw YoutubeApiException::uploadFailed('Only completed clips with a rendered video can be uploaded.', context: ['clip' => $clip->id]);
        }

        if (! $account->status->canUpload()) {
            throw YoutubeApiException::uploadFailed('The selected channel needs to be reconnected before uploading.', context: ['account' => $account->id]);
        }

        return $this->scheduler->schedule($clip, $account, $request, $scheduledAt);
    }
}
