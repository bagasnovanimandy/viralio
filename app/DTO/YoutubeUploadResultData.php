<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Result of a successful resumable upload to YouTube.
 */
final readonly class YoutubeUploadResultData
{
    public function __construct(
        public string $videoId,
        public string $url,
        public string $privacyStatus,
    ) {}

    public static function forVideoId(string $videoId, string $privacyStatus): self
    {
        return new self(
            videoId: $videoId,
            url: "https://www.youtube.com/watch?v={$videoId}",
            privacyStatus: $privacyStatus,
        );
    }
}
