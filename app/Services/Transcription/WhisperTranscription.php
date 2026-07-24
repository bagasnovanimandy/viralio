<?php

declare(strict_types=1);

namespace App\Services\Transcription;

use App\Contracts\TranscriptionInterface;
use App\DTO\TranscriptData;
use App\DTO\TranscriptSegmentData;
use App\Enums\TranscriptionProvider;
use App\Exceptions\TranscriptionException;
use App\Support\ProcessRunner;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Transcribes audio with faster-whisper (CPU) via docker/transcriber/transcribe.py.
 *
 * Whisper derives timestamps from the audio itself, so subtitles stay in sync —
 * the whole reason to prefer it over an LLM's estimated timings.
 */
final class WhisperTranscription implements TranscriptionInterface
{
    public function __construct(private readonly ProcessRunner $process) {}

    public function transcribe(string $audioPath, ?string $language = null): TranscriptData
    {
        if (! $this->disk()->exists($audioPath)) {
            throw TranscriptionException::because('Audio file not found for transcription.', ['path' => $audioPath]);
        }

        $command = [
            (string) config('viralio.transcription.whisper.python', 'python3'),
            (string) config('viralio.transcription.whisper.script', '/usr/local/bin/transcribe.py'),
            '--input', $this->disk()->path($audioPath),
            '--model', (string) config('viralio.transcription.whisper.model', 'small'),
            '--compute-type', (string) config('viralio.transcription.whisper.compute_type', 'int8'),
            '--download-root', (string) config('viralio.transcription.whisper.download_root', '/usr/local/share/whisper'),
        ];

        if ($language !== null) {
            $command[] = '--language';
            $command[] = $language;
        }

        $result = $this->process->run($command, timeout: (int) config('viralio.queue.timeout', 3600));

        if ($result->exitCode() !== 0) {
            throw TranscriptionException::because('Whisper transcription failed.', [
                'path' => $audioPath,
                'stderr' => str($result->errorOutput())->limit(1500)->toString(),
            ]);
        }

        return $this->parse($result->output(), $language);
    }

    private function parse(string $stdout, ?string $language): TranscriptData
    {
        // The tool prints one JSON object; take the last non-empty line to be safe.
        $line = collect(preg_split('/\r?\n/', trim($stdout)) ?: [])
            ->filter(fn (string $l): bool => trim($l) !== '')
            ->last();

        /** @var array<string, mixed>|null $data */
        $data = is_string($line) ? json_decode($line, true) : null;

        if (! is_array($data)) {
            throw TranscriptionException::because('Whisper returned invalid JSON.', ['raw' => str($stdout)->limit(500)->toString()]);
        }

        $text = trim((string) ($data['text'] ?? ''));

        if ($text === '') {
            throw TranscriptionException::because('Whisper returned an empty transcript.');
        }

        $segments = [];
        foreach ((array) ($data['segments'] ?? []) as $segment) {
            if (is_array($segment)) {
                $segments[] = TranscriptSegmentData::fromArray($segment);
            }
        }

        return new TranscriptData(
            text: $text,
            segments: $segments,
            language: isset($data['language']) ? (string) $data['language'] : $language,
            provider: $this->provider(),
        );
    }

    public function provider(): TranscriptionProvider
    {
        return TranscriptionProvider::Whisper;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('viralio.disk'));
    }
}
