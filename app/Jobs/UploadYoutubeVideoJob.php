<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\YoutubeTokenRefresher;
use App\Contracts\YoutubeUploader;
use App\DTO\YoutubeUploadRequestData;
use App\Enums\UploadStatus;
use App\Events\VideoUploadedToYoutube;
use App\Exceptions\YoutubeApiException;
use App\Models\UploadJob;
use App\Repositories\Contracts\UploadRepositoryInterface;
use Throwable;

/**
 * Publishes a clip to YouTube: refresh token → upload (chunked, with progress)
 * → persist the resulting video id/url → mark published. Non-retryable failures
 * release the remaining attempts so the job fails fast into the retry UI.
 */
final class UploadYoutubeVideoJob extends UploadPipelineJob
{
    public function __construct(public readonly int $uploadJobId)
    {
        parent::__construct();
    }

    public function handle(
        YoutubeTokenRefresher $tokens,
        YoutubeUploader $uploader,
        UploadRepositoryInterface $uploads,
    ): void {
        $job = UploadJob::query()->with(['clip', 'account', 'upload'])->find($this->uploadJobId);

        if ($job === null || $job->status === UploadStatus::Cancelled) {
            return;
        }

        $clip = $job->clip;
        $account = $job->account;
        $draft = $job->upload;

        if ($clip === null || $account === null || $draft === null) {
            $uploads->markStatus($job, UploadStatus::Failed, 'Missing clip, account, or upload metadata.');

            return;
        }

        $request = YoutubeUploadRequestData::fromUpload($draft);

        $job->attempts = $job->attempts + 1;
        $job->save();

        try {
            // Never force a re-login: refresh the token if it has lapsed.
            $account = $tokens->ensureFresh($account);

            $uploads->markStatus($job, UploadStatus::Uploading);

            $result = $uploader->upload(
                $account,
                $clip,
                $request,
                function (int $percent) use ($uploads, $job): void {
                    $uploads->updateProgress($job, $percent);
                },
            );

            $uploads->markStatus($job, UploadStatus::Processing);
            $uploads->updateProgress($job, 100);
            $uploads->recordUpload($job, $result, $request, $clip->duration);
            $uploads->markStatus($job, UploadStatus::Published);

            VideoUploadedToYoutube::dispatch($job->id);
        } catch (YoutubeApiException $e) {
            // A non-retryable error shouldn't burn the remaining attempts.
            if (! $e->retryable) {
                $this->fail($e);
            }

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $job = UploadJob::query()->find($this->uploadJobId);

        if ($job === null) {
            return;
        }

        $job->status = UploadStatus::Failed;
        $job->error_message = $exception->getMessage();
        $job->save();
    }
}
