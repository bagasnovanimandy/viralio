<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\VideoMetadataData;

interface YoutubeDownloader
{
    public function getMetadata(string $url): VideoMetadataData;

    /**
     * Download the best mp4 and return the absolute path on the storage disk root.
     */
    public function download(string $url, string $destination): string;

    public function getThumbnail(string $url, string $destination): ?string;

    public function getDuration(string $url): ?int;
}
