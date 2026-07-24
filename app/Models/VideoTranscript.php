<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $video_id
 * @property string $provider
 * @property ?string $language
 * @property ?string $text
 * @property list<array{start: float, end: float, text: string}>|null $segments
 */
class VideoTranscript extends Model
{
    protected $fillable = [
        'video_id',
        'provider',
        'language',
        'text',
        'segments',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'segments' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Video, $this>
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }
}
