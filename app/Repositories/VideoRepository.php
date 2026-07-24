<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\VideoStatus;
use App\Models\Video;
use App\Repositories\Contracts\VideoRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class VideoRepository implements VideoRepositoryInterface
{
    public function create(array $attributes): Video
    {
        return Video::query()->create($attributes);
    }

    public function find(int $id): ?Video
    {
        return Video::query()->find($id);
    }

    public function update(Video $video, array $attributes): Video
    {
        $video->fill($attributes)->save();

        return $video->refresh();
    }

    public function markStatus(Video $video, VideoStatus $status): Video
    {
        $video->status = $status;

        if ($status === VideoStatus::Downloading && $video->processing_started_at === null) {
            $video->processing_started_at = now();
        }

        if ($status === VideoStatus::Completed) {
            $video->processing_completed_at = now();
            $video->error_message = null;
        }

        $video->save();

        return $video;
    }

    public function markFailed(Video $video, string $reason): Video
    {
        $video->status = VideoStatus::Failed;
        $video->error_message = $reason;
        $video->processing_completed_at = now();
        $video->save();

        return $video;
    }

    public function paginateForUser(?int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return Video::query()
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
            ->withCount('clips')
            ->latest()
            ->paginate($perPage);
    }
}
