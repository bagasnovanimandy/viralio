<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoHighlight extends Model
{
    protected $fillable = [
        'video_id',
        'title',
        'reason',
        'start_time',
        'end_time',
        'start_seconds',
        'end_seconds',
        'score',
        'hook',
        'emotion',
        'curiosity',
        'education',
        'entertainment',
        'shareability',
        'category',
        'confidence',
        'hook_summary',
        'raw',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'raw' => 'array',
            'score' => 'integer',
            'hook' => 'integer',
            'emotion' => 'integer',
            'curiosity' => 'integer',
            'education' => 'integer',
            'entertainment' => 'integer',
            'shareability' => 'integer',
            'confidence' => 'integer',
            'start_seconds' => 'integer',
            'end_seconds' => 'integer',
            'sort_order' => 'integer',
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
     * @return HasMany<GeneratedClip, $this>
     */
    public function clips(): HasMany
    {
        return $this->hasMany(GeneratedClip::class);
    }

    public function durationSeconds(): int
    {
        return max(0, $this->end_seconds - $this->start_seconds);
    }
}
