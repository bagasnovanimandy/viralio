<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ClipStatus;
use App\Models\GeneratedClip;
use App\Models\Video;
use App\Models\VideoHighlight;
use App\Repositories\Contracts\ClipRepositoryInterface;

final class ClipRepository implements ClipRepositoryInterface
{
    public function createPendingFromHighlight(Video $video, VideoHighlight $highlight): GeneratedClip
    {
        return $video->clips()->create([
            'video_highlight_id' => $highlight->id,
            'title' => $highlight->title,
            'score' => $highlight->score,
            'reason' => $highlight->reason,
            'duration' => $highlight->durationSeconds(),
            'resolution' => config('viralio.clips.resolution'),
            'status' => ClipStatus::Pending,
        ]);
    }

    public function update(GeneratedClip $clip, array $attributes): GeneratedClip
    {
        $clip->fill($attributes)->save();

        return $clip->refresh();
    }

    public function markStatus(GeneratedClip $clip, ClipStatus $status): GeneratedClip
    {
        $clip->status = $status;
        $clip->save();

        return $clip;
    }
}
