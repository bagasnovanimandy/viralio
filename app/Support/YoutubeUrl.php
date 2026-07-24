<?php

declare(strict_types=1);

namespace App\Support;

/**
 * YouTube URL validation + video-id extraction (watch, youtu.be, shorts, embed).
 */
final class YoutubeUrl
{
    private const PATTERN = '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~i';

    public static function isValid(string $url): bool
    {
        return self::extractId($url) !== null;
    }

    public static function extractId(string $url): ?string
    {
        if (preg_match(self::PATTERN, $url, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
