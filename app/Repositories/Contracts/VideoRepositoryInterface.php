<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\VideoStatus;
use App\Models\Video;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface VideoRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Video;

    public function find(int $id): ?Video;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Video $video, array $attributes): Video;

    public function markStatus(Video $video, VideoStatus $status): Video;

    public function markFailed(Video $video, string $reason): Video;

    /**
     * @return LengthAwarePaginator<int, Video>
     */
    public function paginateForUser(?int $userId, int $perPage = 15): LengthAwarePaginator;
}
