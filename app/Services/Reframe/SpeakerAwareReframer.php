<?php

declare(strict_types=1);

namespace App\Services\Reframe;

use App\Contracts\Reframer;
use App\Exceptions\ReframeException;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Support\ProcessRunner;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Drives the Python speaker-aware reframer (docker/reframer/reframe.py) that
 * crops a horizontal clip to 9:16 following whoever is talking. Confined here so
 * the pipeline depends only on {@see Reframer}.
 */
final class SpeakerAwareReframer implements Reframer
{
    public function __construct(
        private readonly ProcessRunner $process,
        private readonly SettingsRepositoryInterface $settings,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) $this->settings->get('reframe.enabled', config('viralio.reframe.enabled', true));
    }

    public function reframe(string $inputPath, string $outputPath, string $resolution): string
    {
        [$width, $height] = $this->parseResolution($resolution);

        $input = $this->absolute($inputPath);
        $output = $this->prepareOutput($outputPath);

        $result = $this->process->run([
            $this->python(),
            $this->script(),
            '--input', $input,
            '--output', $output,
            '--width', (string) $width,
            '--height', (string) $height,
            '--fps', (string) $this->settings->get('reframe.analysis_fps', config('viralio.reframe.analysis_fps', 8)),
            '--smoothing', (string) config('viralio.reframe.smoothing', 0.25),
            '--model', (string) config('viralio.reframe.model', '/usr/local/share/mediapipe/face_landmarker.task'),
            '--ffmpeg', (string) $this->settings->get('binaries.ffmpeg', config('viralio.binaries.ffmpeg')),
        ], timeout: (int) config('viralio.reframe.timeout', config('viralio.queue.timeout', 3600)));

        if ($result->exitCode() !== 0 || ! is_file($output)) {
            throw ReframeException::because('Speaker-aware reframing failed.', [
                'exit_code' => $result->exitCode(),
                'stdout' => trim($result->output()),
                'stderr' => str($result->errorOutput())->limit(1500)->toString(),
            ]);
        }

        return $outputPath;
    }

    private function python(): string
    {
        return (string) config('viralio.reframe.python', 'python3');
    }

    private function script(): string
    {
        return (string) config('viralio.reframe.script', '/usr/local/bin/reframe.py');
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
