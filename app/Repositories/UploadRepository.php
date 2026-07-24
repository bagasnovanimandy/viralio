<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTO\YoutubeUploadRequestData;
use App\DTO\YoutubeUploadResultData;
use App\Enums\UploadStatus;
use App\Models\GeneratedClip;
use App\Models\UploadJob;
use App\Models\YoutubeAccount;
use App\Models\YoutubeUpload;
use App\Repositories\Contracts\UploadRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class UploadRepository implements UploadRepositoryInterface
{
    public function createJob(
        GeneratedClip $clip,
        YoutubeAccount $account,
        YoutubeUploadRequestData $request,
        ?Carbon $scheduledAt,
    ): UploadJob {
        return DB::transaction(function () use ($clip, $account, $request, $scheduledAt): UploadJob {
            $job = UploadJob::query()->create([
                'generated_clip_id' => $clip->id,
                'youtube_account_id' => $account->id,
                'status' => UploadStatus::Waiting,
                'progress' => 0,
                'scheduled_at' => $scheduledAt,
            ]);

            // Persist the operator's metadata as a draft so retries don't re-prompt.
            $job->upload()->create([
                'title' => $request->title,
                'description' => $request->description,
                'tags' => $request->tags,
                'privacy_status' => $request->privacy,
                'category' => $request->category,
            ]);

            return $job;
        });
    }

    public function markStatus(UploadJob $job, UploadStatus $status, ?string $error = null): UploadJob
    {
        $job->status = $status;
        $job->error_message = $error;

        if ($status === UploadStatus::Published) {
            $job->progress = 100;
            $job->published_at = now();
        }

        $job->save();

        return $job;
    }

    public function updateProgress(UploadJob $job, int $progress): UploadJob
    {
        $job->progress = max(0, min(100, $progress));
        $job->save();

        return $job;
    }

    public function recordUpload(UploadJob $job, YoutubeUploadResultData $result, YoutubeUploadRequestData $request, ?int $duration): YoutubeUpload
    {
        $upload = $job->upload()->firstOrNew([]);

        $upload->fill([
            'youtube_video_id' => $result->videoId,
            'youtube_url' => $result->url,
            'title' => $request->title,
            'description' => $request->description,
            'tags' => $request->tags,
            'privacy_status' => $result->privacyStatus,
            'category' => $request->category,
            'duration' => $duration,
            'published_at' => now(),
            'uploaded_at' => now(),
        ]);

        $upload->save();

        return $upload;
    }
}
