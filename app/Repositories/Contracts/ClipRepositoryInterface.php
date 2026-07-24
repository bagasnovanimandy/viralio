<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\ClipStatus;
use App\Models\GeneratedClip;
use App\Models\Video;
use App\Models\VideoHighlight;

interface ClipRepositoryInterface
{
    public function createPendingFromHighlight(Video $video, VideoHighlight $highlight): GeneratedClip;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(GeneratedClip $clip, array $attributes): GeneratedClip;

    public function markStatus(GeneratedClip $clip, ClipStatus $status): GeneratedClip;
}
