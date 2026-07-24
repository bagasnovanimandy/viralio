<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClipStatus;
use App\Support\StoragePaths;
use Database\Factories\GeneratedClipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $video_id
 * @property ?int $video_highlight_id
 * @property string $title
 * @property int $score
 * @property ?string $reason
 * @property ?int $duration
 * @property ?string $resolution
 * @property ?string $thumbnail_path
 * @property ?string $video_path
 * @property ?string $subtitle_path
 * @property ClipStatus $status
 * @property ?int $processing_time
 * @property ?string $error_message
 * @property ?Video $video
 * @property ?VideoHighlight $highlight
 */
class GeneratedClip extends Model
{
    /** @use HasFactory<GeneratedClipFactory> */
    use HasFactory;

    /**
     * On (permanent) delete, remove this clip's own files (final, intermediate
     * renders, thumbnail, subtitle).
     */
    protected static function booted(): void
    {
        static::deleting(function (GeneratedClip $clip): void {
            Storage::disk(config('viralio.disk'))->delete(array_values(array_filter([
                $clip->video_path,
                $clip->thumbnail_path,
                $clip->subtitle_path,
                StoragePaths::clipRaw($clip->video_id, $clip->id),
                StoragePaths::clipVertical($clip->video_id, $clip->id),
                StoragePaths::clipFinal($clip->video_id, $clip->id),
            ])));
        });
    }

    protected $fillable = [
        'video_id',
        'video_highlight_id',
        'title',
        'score',
        'reason',
        'duration',
        'resolution',
        'thumbnail_path',
        'video_path',
        'subtitle_path',
        'status',
        'processing_time',
        'error_message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClipStatus::class,
            'score' => 'integer',
            'duration' => 'integer',
            'processing_time' => 'integer',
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
     * @return BelongsTo<VideoHighlight, $this>
     */
    public function highlight(): BelongsTo
    {
        return $this->belongsTo(VideoHighlight::class, 'video_highlight_id');
    }

    /**
     * @return HasMany<UploadJob, $this>
     */
    public function uploadJobs(): HasMany
    {
        return $this->hasMany(UploadJob::class, 'generated_clip_id');
    }

    public function previewUrl(): ?string
    {
        return $this->video_path !== null ? route('media.clips.preview', $this) : null;
    }

    public function downloadUrl(): ?string
    {
        return $this->video_path !== null ? route('media.clips.download', $this) : null;
    }

    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail_path !== null ? route('media.clips.thumbnail', $this) : null;
    }
}
