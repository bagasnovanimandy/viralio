<?php

declare(strict_types=1);

namespace App\Services\Ffmpeg;

use App\Contracts\VideoProcessor;
use App\Exceptions\FfmpegException;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Support\ProcessRunner;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * FFmpeg wrapper. Every ffmpeg/ffprobe invocation is confined to this service.
 */
final class FfmpegService implements VideoProcessor
{
    public function __construct(
        private readonly ProcessRunner $process,
        private readonly SettingsRepositoryInterface $settings,
    ) {}

    public function extractAudio(string $videoPath, string $audioPath): string
    {
        $input = $this->absolute($videoPath);
        $output = $this->prepareOutput($audioPath);

        $this->execute([
            $this->ffmpeg(), '-y', '-i', $input,
            '-vn', '-acodec', 'libmp3lame', '-ar', '16000', '-ac', '1',
            $output,
        ], 'extract audio', ['video' => $videoPath]);

        return $audioPath;
    }

    public function splitAudio(string $audioPath, int $chunkSeconds, string $outputDir): array
    {
        $input = $this->absolute($audioPath);
        $pattern = $this->prepareOutput(rtrim($outputDir, '/').'/chunk_%03d.mp3');
        $dir = dirname($pattern);

        // Re-encode (not -c copy) so segment boundaries are accurate.
        $this->execute([
            $this->ffmpeg(), '-y', '-i', $input,
            '-f', 'segment', '-segment_time', (string) max(1, $chunkSeconds),
            '-acodec', 'libmp3lame', '-ar', '16000', '-ac', '1',
            $pattern,
        ], 'split audio', ['audio' => $audioPath, 'chunk_seconds' => $chunkSeconds]);

        $files = glob($dir.'/chunk_*.mp3') ?: [];
        sort($files);

        // Rebuild disk-relative paths from the known output dir + file name.
        // Stripping the absolute disk root breaks on Windows, where path('')
        // mixes "\\" and "/" separators and never matches the glob results.
        $relativeDir = rtrim($outputDir, '/');

        return array_map(
            static fn (string $absolute): string => $relativeDir.'/'.basename($absolute),
            $files,
        );
    }

    public function generateClip(string $videoPath, int $startSeconds, int $durationSeconds, string $outputPath): string
    {
        $input = $this->absolute($videoPath);
        $output = $this->prepareOutput($outputPath);

        $this->execute([
            $this->ffmpeg(), '-y',
            '-ss', (string) $startSeconds,
            '-i', $input,
            '-t', (string) max(1, $durationSeconds),
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23',
            '-c:a', 'aac', '-b:a', '128k',
            '-movflags', '+faststart',
            $output,
        ], 'generate clip', ['video' => $videoPath, 'start' => $startSeconds, 'duration' => $durationSeconds]);

        return $outputPath;
    }

    public function cropVertical(string $inputPath, string $outputPath, string $resolution = '1080x1920'): string
    {
        $input = $this->absolute($inputPath);
        $output = $this->prepareOutput($outputPath);
        [$width, $height] = $this->parseResolution($resolution);

        // Blurred, filled 9:16 background with the source centered on top.
        $filter = sprintf(
            '[0:v]split=2[bg][fg];'
            .'[bg]scale=%1$d:%2$d:force_original_aspect_ratio=increase,crop=%1$d:%2$d,boxblur=20:5[bgb];'
            .'[fg]scale=%1$d:-2:force_original_aspect_ratio=decrease[fgs];'
            .'[bgb][fgs]overlay=(W-w)/2:(H-h)/2',
            $width,
            $height,
        );

        $this->execute([
            $this->ffmpeg(), '-y', '-i', $input,
            '-filter_complex', $filter,
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23',
            '-c:a', 'aac', '-b:a', '128k',
            '-movflags', '+faststart',
            $output,
        ], 'crop vertical', ['video' => $inputPath, 'resolution' => $resolution]);

        return $outputPath;
    }

    public function burnSubtitle(string $videoPath, string $subtitlePath, string $outputPath): string
    {
        $input = $this->absolute($videoPath);
        $output = $this->prepareOutput($outputPath);
        $subtitle = $this->absolute($subtitlePath);

        // The ASS file already carries the full style; ffmpeg only needs the path
        // (colons/backslashes escaped for the filtergraph).
        $escaped = str_replace([':', '\\'], ['\\:', '\\\\'], $subtitle);

        $this->execute([
            $this->ffmpeg(), '-y', '-i', $input,
            '-vf', sprintf("ass='%s'", $escaped),
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23',
            '-c:a', 'copy',
            $output,
        ], 'burn subtitle', ['video' => $videoPath, 'subtitle' => $subtitlePath]);

        return $outputPath;
    }

    public function generateThumbnail(string $videoPath, string $outputPath, int $atSecond = 1): string
    {
        $input = $this->absolute($videoPath);
        $output = $this->prepareOutput($outputPath);

        $this->execute([
            $this->ffmpeg(), '-y',
            '-ss', (string) max(0, $atSecond),
            '-i', $input,
            '-frames:v', '1', '-q:v', '2',
            $output,
        ], 'generate thumbnail', ['video' => $videoPath]);

        return $outputPath;
    }

    public function durationOf(string $videoPath): ?float
    {
        $result = $this->process->run([
            $this->ffprobe(), '-v', 'quiet',
            '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $this->absolute($videoPath),
        ], timeout: 60);

        if ($result->failed()) {
            return null;
        }

        $value = trim($result->output());

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * @param  list<string>  $command
     * @param  array<string, mixed>  $context
     */
    private function execute(array $command, string $action, array $context): void
    {
        $result = $this->process->run($command, timeout: (int) $this->settings->get('queue.timeout', config('viralio.queue.timeout')));

        if ($result->failed()) {
            throw FfmpegException::because("FFmpeg failed to {$action}.", [
                ...$context,
                'stderr' => str($result->errorOutput())->limit(2000)->toString(),
            ]);
        }
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseResolution(string $resolution): array
    {
        $parts = explode('x', strtolower($resolution));
        $width = (int) $parts[0];
        $height = (int) ($parts[1] ?? 1920);

        return [$width > 0 ? $width : 1080, $height > 0 ? $height : 1920];
    }

    private function ffmpeg(): string
    {
        return (string) $this->settings->get('binaries.ffmpeg', config('viralio.binaries.ffmpeg'));
    }

    private function ffprobe(): string
    {
        return (string) $this->settings->get('binaries.ffprobe', config('viralio.binaries.ffprobe'));
    }

    private function absolute(string $path): string
    {
        return $this->disk()->path($path);
    }

    private function prepareOutput(string $path): string
    {
        $absolute = $this->disk()->path($path);
        $dir = dirname($absolute);

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $absolute;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('viralio.disk'));
    }
}
