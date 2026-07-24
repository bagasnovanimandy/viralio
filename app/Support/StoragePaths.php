<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Central definition of every artifact's location on the storage disk.
 * Keeping the layout in one place keeps the pipeline and UI in sync.
 */
final class StoragePaths
{
    public static function source(int $videoId): string
    {
        return self::dir('videos', $videoId).'/source.mp4';
    }

    public static function audio(int $videoId): string
    {
        return self::dir('audio', $videoId).'/audio.mp3';
    }

    public static function clipRaw(int $videoId, int $clipId): string
    {
        return self::dir('clips', $videoId)."/{$clipId}_raw.mp4";
    }

    public static function clipVertical(int $videoId, int $clipId): string
    {
        return self::dir('clips', $videoId)."/{$clipId}_vertical.mp4";
    }

    public static function clipFinal(int $videoId, int $clipId): string
    {
        return self::dir('clips', $videoId)."/{$clipId}.mp4";
    }

    public static function subtitle(int $videoId, int $clipId): string
    {
        return self::dir('subtitles', $videoId)."/{$clipId}.ass";
    }

    public static function thumbnail(int $videoId, int $clipId): string
    {
        return self::dir('thumbnails', $videoId)."/{$clipId}.jpg";
    }

    private static function dir(string $key, int $videoId): string
    {
        $base = (string) config("viralio.paths.{$key}", $key);

        return "{$base}/{$videoId}";
    }
}
