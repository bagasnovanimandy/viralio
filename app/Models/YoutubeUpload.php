<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\YoutubeUploadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $upload_job_id
 * @property string $youtube_video_id
 * @property string $youtube_url
 * @property string $title
 * @property ?string $description
 * @property ?array<int, string> $tags
 * @property string $privacy_status
 * @property ?string $category
 * @property ?int $duration
 * @property int $views
 * @property int $likes
 * @property int $comments
 * @property int $favorites
 * @property ?Carbon $published_at
 * @property ?Carbon $synced_at
 * @property ?Carbon $uploaded_at
 * @property ?UploadJob $uploadJob
 */
class YoutubeUpload extends Model
{
    /** @use HasFactory<YoutubeUploadFactory> */
    use HasFactory;

    protected $fillable = [
        'upload_job_id',
        'youtube_video_id',
        'youtube_url',
        'title',
        'description',
        'tags',
        'privacy_status',
        'category',
        'duration',
        'views',
        'likes',
        'comments',
        'favorites',
        'published_at',
        'synced_at',
        'uploaded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'duration' => 'integer',
            'views' => 'integer',
            'likes' => 'integer',
            'comments' => 'integer',
            'favorites' => 'integer',
            'published_at' => 'datetime',
            'synced_at' => 'datetime',
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<UploadJob, $this>
     */
    public function uploadJob(): BelongsTo
    {
        return $this->belongsTo(UploadJob::class);
    }
}
