<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\YoutubeAccountStatus;
use Database\Factories\YoutubeAccountFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;

/**
 * @property int $id
 * @property ?int $user_id
 * @property string $channel_id
 * @property string $channel_name
 * @property ?string $channel_thumbnail
 * @property ?string $access_token
 * @property ?string $refresh_token
 * @property ?Carbon $expires_at
 * @property ?array<int, string> $scopes
 * @property YoutubeAccountStatus $status
 * @property ?User $user
 */
class YoutubeAccount extends Model
{
    /** @use HasFactory<YoutubeAccountFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'channel_id',
        'channel_name',
        'channel_thumbnail',
        'access_token',
        'refresh_token',
        'expires_at',
        'scopes',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'scopes' => 'array',
            'status' => YoutubeAccountStatus::class,
        ];
    }

    /**
     * Encrypt the access token at rest (mirrors the ApiKey pattern).
     *
     * @return Attribute<?string, ?string>
     */
    protected function accessToken(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => filled($value) ? Crypt::decryptString($value) : null,
            set: fn (?string $value): ?string => filled($value) ? Crypt::encryptString($value) : null,
        );
    }

    /**
     * @return Attribute<?string, ?string>
     */
    protected function refreshToken(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => filled($value) ? Crypt::decryptString($value) : null,
            set: fn (?string $value): ?string => filled($value) ? Crypt::encryptString($value) : null,
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<UploadJob, $this>
     */
    public function uploadJobs(): HasMany
    {
        return $this->hasMany(UploadJob::class);
    }

    /**
     * A minute of leeway so a token isn't used moments before it lapses.
     */
    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isBefore(now()->addMinute());
    }

    public function needsReconnect(): bool
    {
        return $this->status === YoutubeAccountStatus::ReconnectRequired
            || $this->status === YoutubeAccountStatus::Revoked;
    }
}
