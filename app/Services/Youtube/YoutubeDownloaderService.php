<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Contracts\YoutubeDownloader;
use App\DTO\VideoMetadataData;
use App\Exceptions\YoutubeException;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Support\ProcessRunner;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * yt-dlp wrapper. All binary invocation is confined here.
 */
final class YoutubeDownloaderService implements YoutubeDownloader
{
    public function __construct(
        private readonly ProcessRunner $process,
        private readonly SettingsRepositoryInterface $settings,
    ) {}

    public function getMetadata(string $url): VideoMetadataData
    {
        $result = $this->process->run([
            $this->binary(),
            '--no-warnings',
            '--dump-single-json',
            '--no-playlist',
            $url,
        ], timeout: 120);

        if ($result->failed()) {
            throw YoutubeException::because('Failed to read YouTube metadata.', [
                'url' => $url,
                'stderr' => $result->errorOutput(),
            ]);
        }

        /** @var array<string, mixed>|null $data */
        $data = json_decode(trim($result->output()), true);

        if (! is_array($data)) {
            throw YoutubeException::because('yt-dlp returned invalid metadata JSON.', ['url' => $url]);
        }

        return VideoMetadataData::fromYtDlp($data);
    }

    public function download(string $url, string $destination): string
    {
        $absolute = $this->disk()->path($destination);
        $this->ensureDirectory($absolute);

        $result = $this->process->run([
            $this->binary(),
            '--no-warnings',
            '--no-playlist',
            '--force-overwrites',
            '--merge-output-format', 'mp4',
            '-f', 'bestvideo[ext=mp4]+bestaudio[ext=m4a]/best[ext=mp4]/best',
            '-o', $absolute,
            $url,
        ], timeout: (int) $this->settings->get('queue.timeout', config('viralio.queue.timeout')));

        if ($result->failed() || ! is_file($absolute)) {
            throw YoutubeException::because('Failed to download YouTube video.', [
                'url' => $url,
                'stderr' => $result->errorOutput(),
            ]);
        }

        return $destination;
    }

    public function getThumbnail(string $url, string $destination): ?string
    {
        $metadata = $this->getMetadata($url);

        if ($metadata->thumbnailUrl === null) {
            return null;
        }

        $contents = @file_get_contents($metadata->thumbnailUrl);

        if ($contents === false) {
            return null;
        }

        $this->disk()->put($destination, $contents);

        return $destination;
    }

    public function getDuration(string $url): ?int
    {
        return $this->getMetadata($url)->duration;
    }

    private function binary(): string
    {
        return (string) $this->settings->get('binaries.yt_dlp', config('viralio.binaries.yt_dlp'));
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('viralio.disk'));
    }

    private function ensureDirectory(string $absolutePath): void
    {
        $dir = dirname($absolutePath);

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }
}
