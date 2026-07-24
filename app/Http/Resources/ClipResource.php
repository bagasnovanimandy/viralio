<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\GeneratedClip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GeneratedClip
 */
class ClipResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'video_id' => $this->video_id,
            'title' => $this->title,
            'score' => $this->score,
            'reason' => $this->reason,
            'duration' => $this->duration,
            'resolution' => $this->resolution,
            'status' => $this->status->value,
            'processing_time_ms' => $this->processing_time,
            'preview_url' => $this->previewUrl(),
            'download_url' => $this->downloadUrl(),
            'thumbnail_url' => $this->thumbnailUrl(),
            'created_at' => $this->created_at,
        ];
    }
}
