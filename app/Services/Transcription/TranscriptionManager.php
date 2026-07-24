<?php

declare(strict_types=1);

namespace App\Services\Transcription;

use App\Contracts\TranscriptionInterface;
use App\DTO\TranscriptData;
use App\Enums\TranscriptionProvider;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Resolves the active transcription driver from settings and delegates to it,
 * so the pipeline depends on {@see TranscriptionInterface} and never on a
 * concrete provider.
 */
final class TranscriptionManager implements TranscriptionInterface
{
    public function __construct(
        private readonly Container $container,
        private readonly SettingsRepositoryInterface $settings,
    ) {}

    public function transcribe(string $audioPath, ?string $language = null): TranscriptData
    {
        return $this->driver()->transcribe($audioPath, $language);
    }

    public function provider(): TranscriptionProvider
    {
        return $this->driver()->provider();
    }

    public function driver(): TranscriptionInterface
    {
        $name = (string) $this->settings->get('transcription.driver', config('viralio.transcription.driver'));

        return match (TranscriptionProvider::tryFrom($name)) {
            TranscriptionProvider::Gemini => $this->container->make(GeminiTranscription::class),
            TranscriptionProvider::Whisper => $this->container->make(WhisperTranscription::class),
            default => throw new InvalidArgumentException("Unknown transcription driver [{$name}]."),
        };
    }
}
