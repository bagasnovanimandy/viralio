<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Models\GeneratedClip;
use App\Models\Video;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Removes orphaned media — files left on disk whose database records are gone.
 *
 * Two levels:
 *  1. Per-video artifact directories ({base}/{videoId}) whose Video no longer exists.
 *  2. Per-clip files ({clipId}...) inside surviving videos whose clip no longer exists.
 */
final class StorageCleaner
{
    /**
     * @return array{directories: int, files: int, bytes: int}
     */
    public function prune(bool $dryRun = false): array
    {
        $disk = $this->disk();

        /** @var array<string, true> $videoIds */
        $videoIds = Video::query()->pluck('id')->mapWithKeys(fn ($id): array => [(string) $id => true])->all();

        $stats = ['directories' => 0, 'files' => 0, 'bytes' => 0];

        // Level 1 — whole directories for videos that no longer exist.
        foreach ($this->mediaBases() as $base) {
            foreach ($disk->directories($base) as $dir) {
                if (isset($videoIds[basename($dir)])) {
                    continue;
                }

                $stats['bytes'] += $this->directorySize($disk, $dir);
                $stats['files'] += count($disk->allFiles($dir));
                $stats['directories']++;

                if (! $dryRun) {
                    $disk->deleteDirectory($dir);
                }
            }
        }

        // Level 2 — stray clip files inside surviving video directories.
        $clipIdsByVideo = GeneratedClip::query()
            ->get(['id', 'video_id'])
            ->groupBy('video_id')
            ->map(fn ($clips): array => $clips->mapWithKeys(fn ($c): array => [(string) $c->id => true])->all());

        foreach (array_keys($videoIds) as $videoId) {
            $existingClips = $clipIdsByVideo[$videoId] ?? [];

            foreach (['clips', 'thumbnails', 'subtitles'] as $key) {
                $dir = config("viralio.paths.{$key}")."/{$videoId}";

                foreach ($disk->files($dir) as $file) {
                    if (preg_match('/^(\d+)/', basename($file), $m) !== 1) {
                        continue;
                    }

                    if (isset($existingClips[$m[1]])) {
                        continue;
                    }

                    $stats['bytes'] += $disk->size($file);
                    $stats['files']++;

                    if (! $dryRun) {
                        $disk->delete($file);
                    }
                }
            }
        }

        return $stats;
    }

    /**
     * @return list<string>
     */
    private function mediaBases(): array
    {
        return array_values(array_map(
            fn (string $key): string => (string) config("viralio.paths.{$key}", $key),
            ['videos' => 'videos', 'audio' => 'audio', 'clips' => 'clips', 'thumbnails' => 'thumbnails', 'subtitles' => 'subtitles'],
        ));
    }

    private function directorySize(Filesystem $disk, string $dir): int
    {
        return collect($disk->allFiles($dir))->sum(fn (string $file): int => $disk->size($file));
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('viralio.disk'));
    }
}
