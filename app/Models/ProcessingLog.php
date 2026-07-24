<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LogStatus;
use App\Enums\ProcessingStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessingLog extends Model
{
    protected $fillable = [
        'video_id',
        'generated_clip_id',
        'step',
        'status',
        'message',
        'context',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step' => ProcessingStep::class,
            'status' => LogStatus::class,
            'context' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Video, $this>
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /**
     * @return BelongsTo<GeneratedClip, $this>
     */
    public function clip(): BelongsTo
    {
        return $this->belongsTo(GeneratedClip::class, 'generated_clip_id');
    }
}
