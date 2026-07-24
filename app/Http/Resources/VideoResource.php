<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Video
 */
class VideoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'youtube_url' => $this->youtube_url,
            'youtube_id' => $this->youtube_id,
            'title' => $this->title,
            'channel' => $this->channel,
            'duration' => $this->duration,
            'thumbnail_url' => $this->thumbnail_url,
            'status' => $this->status->value,
            'error_message' => $this->error_message,
            'processing_seconds' => $this->processingSeconds(),
            'clips_count' => $this->whenCounted('clips'),
            'highlights' => HighlightResource::collection($this->whenLoaded('highlights')),
            'clips' => ClipResource::collection($this->whenLoaded('clips')),
            'created_at' => $this->created_at,
        ];
    }
}
