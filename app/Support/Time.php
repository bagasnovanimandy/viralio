<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pure time-format helpers shared by the pipeline (HH:MM:SS <-> seconds).
 */
final class Time
{
    public static function toSeconds(string $timestamp): int
    {
        $timestamp = trim($timestamp);

        // Support fractional seconds like 00:04:20.500
        $parts = array_map('floatval', explode(':', $timestamp));

        return match (count($parts)) {
            3 => (int) round($parts[0] * 3600 + $parts[1] * 60 + $parts[2]),
            2 => (int) round($parts[0] * 60 + $parts[1]),
            1 => (int) round($parts[0]),
            default => 0,
        };
    }

    public static function toTimestamp(int $seconds): string
    {
        $seconds = max(0, $seconds);

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    public static function humanize(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        if ($seconds < 60) {
            return "{$seconds}s";
        }

        $minutes = intdiv($seconds, 60);
        $remaining = $seconds % 60;

        return $remaining > 0 ? "{$minutes}m {$remaining}s" : "{$minutes}m";
    }
}
