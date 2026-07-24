<?php

declare(strict_types=1);

namespace App\Services\Transcription;

use App\Contracts\GeminiClientContract;
use App\Contracts\TranscriptionInterface;
use App\Contracts\VideoProcessor;
use App\DTO\TranscriptData;
use App\DTO\TranscriptSegmentData;
use App\Enums\TranscriptionProvider;
use App\Exceptions\TranscriptionException;
use App\Services\Gemini\Prompts;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Transcribes audio using Gemini's multimodal endpoint via the Files API.
 *
 * Long audio is split into chunks first: a single request for an hour+ of speech
 * would overflow the model's output-token budget and return truncated JSON. Each
 * chunk is transcribed independently and merged back with its time offset.
 */
final class GeminiTranscription implements TranscriptionInterface
{
    private const MIME_TYPE = 'audio/mpeg';

    public function __construct(
        private readonly GeminiClientContract $client,
        private readonly VideoProcessor $processor,
        private readonly LoggerInterface $logger,
    ) {}

    public function transcribe(string $audioPath, ?string $language = null): TranscriptData
    {
        if (! $this->disk()->exists($audioPath)) {
            throw TranscriptionException::because('Audio file not found for transcription.', ['path' => $audioPath]);
        }

        $chunkSeconds = max(60, (int) config('viralio.transcription.chunk_seconds', 600));
        $chunks = $this->resolveChunks($audioPath, $chunkSeconds);

        $fullText = [];
        $segments = [];
        $detectedLanguage = $language;

        // Offset each chunk by the *actual* cumulative duration of the chunks
        // before it — not index * chunk_seconds — so timings don't drift.
        $offset = 0.0;

        foreach ($chunks as $chunkPath) {
            $result = $this->transcribeChunkResiliently($chunkPath);

            if ($result !== null) {
                $detectedLanguage ??= $result['language'];

                if ($result['text'] !== '') {
                    $fullText[] = $result['text'];
                }

                foreach ($result['segments'] as $segment) {
                    $segments[] = new TranscriptSegmentData(
                        start: $segment->start + $offset,
                        end: $segment->end + $offset,
                        text: $segment->text,
                    );
                }
            }

            // Always advance, even for a skipped chunk, to keep later chunks aligned.
            $offset += $this->processor->durationOf($chunkPath) ?? (float) $chunkSeconds;
        }

        $text = trim(implode(' ', $fullText));

        // Only fail hard if *nothing* could be transcribed; a few skipped chunks
        // still leave a usable transcript for highlight detection.
        if ($text === '') {
            throw TranscriptionException::because('Gemini returned an empty transcript.', ['path' => $audioPath]);
        }

        return new TranscriptData(
            text: $text,
            segments: $segments,
            language: $detectedLanguage,
            provider: $this->provider(),
        );
    }

    /**
     * @return list<string>
     */
    private function resolveChunks(string $audioPath, int $chunkSeconds): array
    {
        $duration = $this->processor->durationOf($audioPath);

        if ($duration === null || $duration <= $chunkSeconds) {
            return [$audioPath];
        }

        $chunks = $this->processor->splitAudio($audioPath, $chunkSeconds, dirname($audioPath).'/chunks');

        return $chunks === [] ? [$audioPath] : $chunks;
    }

    /**
     * Transcribe a chunk with retries. Returns null (rather than throwing) once
     * attempts are exhausted so the overall transcript can still be assembled
     * from the remaining chunks.
     *
     * @return array{language: ?string, text: string, segments: list<TranscriptSegmentData>}|null
     */
    private function transcribeChunkResiliently(string $chunkPath): ?array
    {
        $attempts = max(1, (int) config('viralio.transcription.chunk_attempts', 3));

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                return $this->transcribeChunk($chunkPath);
            } catch (Throwable $e) {
                $this->logger->warning('Transcription chunk attempt failed.', [
                    'chunk' => $chunkPath,
                    'attempt' => $attempt,
                    'of' => $attempts,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->logger->error('Skipping audio chunk after exhausting transcription attempts.', ['chunk' => $chunkPath]);

        return null;
    }

    /**
     * @return array{language: ?string, text: string, segments: list<TranscriptSegmentData>}|null
     */
    private function transcribeChunk(string $chunkPath): ?array
    {
        $contents = $this->disk()->get($chunkPath);

        if ($contents === null) {
            throw TranscriptionException::because('Unable to read audio chunk.', ['path' => $chunkPath]);
        }

        // Upload via the Files API rather than inlining base64 — inline requests
        // are capped near 20 MB, which long audio easily exceeds.
        $fileUri = $this->client->uploadFile($contents, self::MIME_TYPE, basename($chunkPath));

        $response = $this->client->generateJsonFromFile(
            Prompts::transcriptionInstruction(),
            $fileUri,
            self::MIME_TYPE,
        );

        $text = trim((string) ($response['text'] ?? ''));
        $segments = [];

        foreach ((array) ($response['segments'] ?? []) as $segment) {
            if (is_array($segment)) {
                $segments[] = TranscriptSegmentData::fromArray($segment);
            }
        }

        if ($text === '' && $segments === []) {
            return null;
        }

        return [
            'language' => isset($response['language']) ? (string) $response['language'] : null,
            'text' => $text,
            'segments' => $segments,
        ];
    }

    public function provider(): TranscriptionProvider
    {
        return TranscriptionProvider::Gemini;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('viralio.disk'));
    }
}
