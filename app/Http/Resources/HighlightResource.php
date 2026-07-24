<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\VideoHighlight;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VideoHighlight
 */
class HighlightResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'reason' => $this->reason,
            'start' => $this->start_time,
            'end' => $this->end_time,
            'score' => $this->score,
            'scores' => [
                'hook' => $this->hook,
                'curiosity' => $this->curiosity,
                'emotion' => $this->emotion,
                'education' => $this->education,
                'entertainment' => $this->entertainment,
                'shareability' => $this->shareability,
            ],
        ];
    }
}
