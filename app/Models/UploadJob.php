<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UploadStatus;
use Database\Factories\UploadJobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $generated_clip_id
 * @property int $youtube_account_id
 * @property UploadStatus $status
 * @property int $progress
 * @property int $attempts
 * @property ?Carbon $scheduled_at
 * @property ?Carbon $published_at
 * @property ?string $error_message
 * @property ?GeneratedClip $clip
 * @property ?YoutubeAccount $account
 * @property ?YoutubeUpload $upload
 */
class UploadJob extends Model
{
    /** @use HasFactory<UploadJobFactory> */
    use HasFactory;

    protected $fillable = [
        'generated_clip_id',
        'youtube_account_id',
        'status',
        'progress',
        'attempts',
        'scheduled_at',
        'published_at',
        'error_message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UploadStatus::class,
            'progress' => 'integer',
            'attempts' => 'integer',
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<GeneratedClip, $this>
     */
    public function clip(): BelongsTo
    {
        return $this->belongsTo(GeneratedClip::class, 'generated_clip_id');
    }

    /**
     * @return BelongsTo<YoutubeAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(YoutubeAccount::class, 'youtube_account_id');
    }

    /**
     * @return HasOne<YoutubeUpload, $this>
     */
    public function upload(): HasOne
    {
        return $this->hasOne(YoutubeUpload::class);
    }
}
