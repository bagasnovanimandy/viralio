<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VideoStatus;
use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property ?int $user_id
 * @property string $youtube_url
 * @property ?string $youtube_id
 * @property ?string $title
 * @property ?string $description
 * @property ?string $channel
 * @property ?int $duration
 * @property ?string $thumbnail_url
 * @property ?string $video_path
 * @property ?string $audio_path
 * @property VideoStatus $status
 * @property array<string, mixed>|null $metadata
 * @property ?string $error_message
 * @property ?Carbon $processing_started_at
 * @property ?Carbon $processing_completed_at
 * @property ?Carbon $created_at
 * @property ?VideoTranscript $transcript
 */
class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;

    /**
     * On (permanent) delete, remove every artifact directory for this video.
     * Child rows (clips, highlights, logs…) are removed by DB cascade.
     */
    protected static function booted(): void
    {
        static::deleting(function (Video $video): void {
            $disk = Storage::disk(config('viralio.disk'));

            foreach (['videos', 'audio', 'clips', 'thumbnails', 'subtitles'] as $key) {
                $disk->deleteDirectory(config("viralio.paths.{$key}")."/{$video->id}");
            }
        });
    }

    protected $fillable = [
        'user_id',
        'youtube_url',
        'youtube_id',
        'title',
        'description',
        'channel',
        'duration',
        'thumbnail_url',
        'video_path',
        'audio_path',
        'status',
        'metadata',
        'error_message',
        'processing_started_at',
        'processing_completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VideoStatus::class,
            'metadata' => 'array',
            'duration' => 'integer',
            'processing_started_at' => 'datetime',
            'processing_completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne<VideoTranscript, $this>
     */
    public function transcript(): HasOne
    {
        return $this->hasOne(VideoTranscript::class);
    }

    /**
     * @return HasMany<VideoHighlight, $this>
     */
    public function highlights(): HasMany
    {
        return $this->hasMany(VideoHighlight::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<GeneratedClip, $this>
     */
    public function clips(): HasMany
    {
        return $this->hasMany(GeneratedClip::class);
    }

    /**
     * @return HasMany<ProcessingLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ProcessingLog::class)->latest();
    }

    /**
     * @return HasMany<QueueHistory, $this>
     */
    public function queueHistories(): HasMany
    {
        return $this->hasMany(QueueHistory::class);
    }

    public function processingSeconds(): ?int
    {
        if ($this->processing_started_at === null || $this->processing_completed_at === null) {
            return null;
        }

        return (int) $this->processing_started_at->diffInSeconds($this->processing_completed_at, absolute: true);
    }
}
