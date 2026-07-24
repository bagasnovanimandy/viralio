<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\TranscriptData;
use App\Enums\TranscriptionProvider;

/**
 * Abstraction over transcription backends. The pipeline depends only on this,
 * so Whisper (local), an API, or Gemini are drop-in interchangeable.
 */
interface TranscriptionInterface
{
    public function transcribe(string $audioPath, ?string $language = null): TranscriptData;

    public function provider(): TranscriptionProvider;
}
