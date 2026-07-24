<?php

declare(strict_types=1);

namespace App\Contracts;

interface VideoProcessor
{
    public function extractAudio(string $videoPath, string $audioPath): string;

    /**
     * Split an audio file into sequential chunks of at most $chunkSeconds each.
     * Returns the ordered chunk paths (chunk N starts at N * $chunkSeconds).
     *
     * @return list<string>
     */
    public function splitAudio(string $audioPath, int $chunkSeconds, string $outputDir): array;

    /**
     * Cut a segment [start, start+duration] from the source video.
     */
    public function generateClip(string $videoPath, int $startSeconds, int $durationSeconds, string $outputPath): string;

    public function generateThumbnail(string $videoPath, string $outputPath, int $atSecond = 1): string;

    /**
     * Reframe to a 9:16 vertical canvas (blurred padding fallback).
     */
    public function cropVertical(string $inputPath, string $outputPath, string $resolution = '1080x1920'): string;

    public function burnSubtitle(string $videoPath, string $subtitlePath, string $outputPath): string;

    public function durationOf(string $videoPath): ?float;
}
